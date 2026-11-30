<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Generator;

use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Yireo\TestGenerator\Model\ClassStub;

class TestCodeGenerator
{
    private const ASSERTIONS = [
        'string' => 'assertIsString',
        'int' => 'assertIsInt',
        'float' => 'assertIsFloat',
        'bool' => 'assertIsBool',
        'array' => 'assertIsArray',
        'iterable' => 'assertIsIterable',
        'callable' => 'assertIsCallable',
        'object' => 'assertIsObject',
        'true' => 'assertTrue',
        'false' => 'assertFalse',
        'null' => 'assertNull',
        'void' => 'assertNull',
    ];

    private const CHECKS = [
        'string' => 'is_string',
        'int' => 'is_int',
        'float' => 'is_float',
        'bool' => 'is_bool',
        'array' => 'is_array',
        'iterable' => 'is_iterable',
        'callable' => 'is_callable',
        'object' => 'is_object',
        'null' => 'is_null',
    ];

    public function getArgument(PhpGenerator $phpGenerator, ReflectionParameter $reflectionParameter): string
    {
        $type = $this->getMockableType($reflectionParameter->getType());
        if (null === $type) {
            return 'null';
        }

        if ($type->isBuiltin()) {
            return $type->allowsNull() ? 'null' : $this->getBuiltinPlaceholder($type);
        }

        $className = $this->resolveClassName($type, $reflectionParameter->getDeclaringClass());
        if (null === $className) {
            return 'null';
        }

        $phpGenerator->addUse($className);
        $shortClassName = $this->getShortClassName($className);
        if ((new ReflectionClass($className))->isFinal()) {
            return 'new '.$shortClassName;
        }

        return '$this->createMock('.$shortClassName.'::class)';
    }

    public function getMethodCallBody(
        PhpGenerator $phpGenerator,
        ClassStub $classStub,
        ReflectionMethod $reflectionMethod
    ): string {
        $variableName = lcfirst($classStub->getClassName());
        $lines = [];
        $arguments = [];
        foreach ($reflectionMethod->getParameters() as $reflectionParameter) {
            if ($reflectionParameter->isOptional()) {
                break;
            }

            $argumentName = $reflectionParameter->getName();
            if (in_array($argumentName, [$variableName, 'actual', 'this'])) {
                $argumentName .= 'Argument';
            }

            $lines[] = '$'.$argumentName.' = '.$this->getArgument($phpGenerator, $reflectionParameter).';';
            $arguments[] = '$'.$argumentName;
        }

        $returnType = $reflectionMethod->getReturnType();
        $lines[] = '$'.$variableName.' = $this->getInstance();';
        if ($returnType instanceof ReflectionNamedType && $returnType->getName() === 'never') {
            $lines[] = '$this->expectException(\Throwable::class);';
        }

        $assertion = $this->getAssertion($phpGenerator, $returnType, $reflectionMethod->getDeclaringClass());
        if (null === $assertion) {
            $lines[] = '$this->expectNotToPerformAssertions();';
        }

        $call = '$'.$variableName.'->'.$reflectionMethod->getName().'('.implode(', ', $arguments).');';
        if (null === $assertion) {
            $lines[] = $call;
            return implode("\n", $lines);
        }

        $lines[] = '$actual = '.$call;
        if ($assertion !== '') {
            $lines[] = $assertion;
        }

        return implode("\n", $lines);
    }

    private function getAssertion(
        PhpGenerator $phpGenerator,
        ?ReflectionType $returnType,
        ReflectionClass $declaringClass
    ): ?string {
        if (null === $returnType) {
            return null;
        }

        if ($returnType instanceof ReflectionNamedType && false === $returnType->allowsNull()) {
            $name = $returnType->getName();
            if ($name === 'never') {
                return '';
            }

            if (isset(self::ASSERTIONS[$name])) {
                return '$this->'.self::ASSERTIONS[$name].'($actual);';
            }

            $className = $this->resolveClassName($returnType, $declaringClass);
            if (null === $className) {
                return null;
            }

            $phpGenerator->addUse($className);
            return '$this->assertInstanceOf('.$this->getShortClassName($className).'::class, $actual);';
        }

        $checks = [];
        foreach ($this->getNamedTypes($returnType) as $namedType) {
            $check = $this->getCheck($phpGenerator, $namedType, $declaringClass);
            if (null === $check) {
                return null;
            }

            $checks[] = $check;
        }

        if ($returnType->allowsNull() && false === in_array('is_null($actual)', $checks)) {
            $checks[] = 'is_null($actual)';
        }

        if (in_array('is_null($actual)', $checks) && count($checks) === 1) {
            return '$this->assertNull($actual);';
        }

        return '$this->assertTrue('.implode(' || ', array_unique($checks)).');';
    }

    private function getCheck(
        PhpGenerator $phpGenerator,
        ReflectionNamedType $type,
        ReflectionClass $declaringClass
    ): ?string {
        $name = $type->getName();
        if ($name === 'mixed') {
            return null;
        }

        if (in_array($name, ['true', 'false'])) {
            return '$actual === '.$name;
        }

        if (isset(self::CHECKS[$name])) {
            return self::CHECKS[$name].'($actual)';
        }

        $className = $this->resolveClassName($type, $declaringClass);
        if (null === $className) {
            return null;
        }

        $phpGenerator->addUse($className);
        return '$actual instanceof '.$this->getShortClassName($className);
    }

    private function getNamedTypes(ReflectionType $type): array
    {
        if ($type instanceof ReflectionNamedType) {
            return [$type];
        }

        if ($type instanceof ReflectionIntersectionType) {
            return [$type->getTypes()[0]];
        }

        $namedTypes = [];
        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $subType) {
                $namedTypes = array_merge($namedTypes, $this->getNamedTypes($subType));
            }
        }

        return $namedTypes;
    }

    private function getMockableType(?ReflectionType $type): ?ReflectionNamedType
    {
        if (null === $type) {
            return null;
        }

        $namedTypes = array_filter(
            $this->getNamedTypes($type),
            fn (ReflectionNamedType $namedType) => $namedType->getName() !== 'null'
        );

        foreach ($namedTypes as $namedType) {
            if (false === $namedType->isBuiltin()) {
                return $namedType;
            }
        }

        $namedType = reset($namedTypes);
        if (false === $namedType) {
            return null;
        }

        return $namedType;
    }

    private function getBuiltinPlaceholder(ReflectionNamedType $type): string
    {
        return match ($type->getName()) {
            'string' => "''",
            'int' => '0',
            'float' => '0.0',
            'bool', 'false' => 'false',
            'true' => 'true',
            'array', 'iterable' => '[]',
            'callable' => 'fn () => null',
            'object' => 'new \stdClass()',
            default => 'null',
        };
    }

    private function resolveClassName(ReflectionNamedType $type, ?ReflectionClass $declaringClass): ?string
    {
        $className = ltrim($type->getName(), '\\');
        if (in_array(strtolower($className), ['self', 'static']) && $declaringClass) {
            $className = $declaringClass->getName();
        }

        if (strtolower($className) === 'parent' && $declaringClass && $declaringClass->getParentClass()) {
            $className = $declaringClass->getParentClass()->getName();
        }

        if (false === interface_exists($className) && false === class_exists($className)) {
            return null;
        }

        return $className;
    }

    private function getShortClassName(string $className): string
    {
        return substr((string)strrchr('\\'.$className, '\\'), 1);
    }
}
