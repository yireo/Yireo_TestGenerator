<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Model\ClassStub;

// @test-generator-skip-override
class ClassStubTest extends TestCase
{
    public function testGetModuleName()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $filesystem = $this->createMock(Filesystem::class);
        $classStub = new ClassStub($componentRegistrar, $filesystem, 'Yireo_Foobar', 'whatever');
        $this->assertEquals('Yireo_Foobar', $classStub->getModuleName());
    }

    public function testGetFullQualifiedClassName()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $filesystem = $this->createMock(Filesystem::class);

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'whatever', '\Yireo\Foobar\Some\Example');
        $this->assertEquals('Yireo\Foobar\Some\Example', $classStub->getFullQualifiedClassName());

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'whatever', ClassStubTest::class);
        $this->assertEquals(ClassStubTest::class, $classStub->getFullQualifiedClassName());
    }

    public function testGetModuleClassPrefix()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $filesystem = $this->createMock(Filesystem::class);

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'Yireo_Foobar', '\Yireo\Foobar\Some\Example');
        $this->assertEquals('Yireo\Foobar', $classStub->getModuleClassPrefix());
    }

    public function testGetNamespace()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $filesystem = $this->createMock(Filesystem::class);

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'whatever', '\Foo\Bar\Some\Example');
        $this->assertEquals('Foo\Bar\Some', $classStub->getNamespace());

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'whatever', ClassStubTest::class);
        $this->assertEquals('Yireo\TestGenerator\Test\Unit\Model', $classStub->getNamespace());
    }

    public function testGetClassName()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $filesystem = $this->createMock(Filesystem::class);

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'whatever', '\Foo\Bar\Some\Example');
        $this->assertEquals('Example', $classStub->getClassName());
    }

    public function testGetRelativeNamespace()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $filesystem = $this->createMock(Filesystem::class);

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'Yireo_TestGenerator', ClassStubTest::class);
        $this->assertEquals('Test\\Unit\\Model', $classStub->getRelativeNamespace());
    }

    public function testGetRelativeNamespaceForClassInModuleRootNamespace()
    {
        $classStub = $this->createClassStub('Yireo_Foobar', 'Yireo\Foobar\Example');
        $this->assertSame('', $classStub->getRelativeNamespace());
        $this->assertSame('Example.php', $classStub->getRelativePath());
    }

    public function testGetRelativeNamespaceOnlyStripsLeadingPrefix()
    {
        $classStub = $this->createClassStub('Yireo_Foobar', 'Yireo\Foobarbaz\Model\Example');
        $this->assertSame('Yireo\Foobarbaz\Model', $classStub->getRelativeNamespace());

        $classStub = $this->createClassStub('Yireo_Foobar', 'Yireo\Foobar\Model\Yireo\Foobar\Example');
        $this->assertSame('Model\Yireo\Foobar', $classStub->getRelativeNamespace());
    }

    public function testGetRelativePath()
    {
        $classStub = $this->createClassStub('Yireo_Foobar', 'Yireo\Foobar\Model\Sub\Example');
        $this->assertSame('Model/Sub/Example.php', $classStub->getRelativePath());
    }

    public function testGetAbsolutePath()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')
            ->with(ComponentRegistrar::MODULE, 'Yireo_Foobar')
            ->willReturn('/var/www/Yireo_Foobar');

        $classStub = new ClassStub(
            $componentRegistrar,
            $this->createMock(Filesystem::class),
            'Yireo_Foobar',
            'Yireo\Foobar\Model\Example'
        );
        $this->assertSame('/var/www/Yireo_Foobar/Model/Example.php', $classStub->getAbsolutePath());
    }

    public function testGetContents()
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')->willReturn('/var/www/Yireo_Foobar');

        $reader = $this->createMock(ReadInterface::class);
        $reader->expects($this->once())
            ->method('readFile')
            ->with('/var/www/Yireo_Foobar/Example.php')
            ->willReturn('<?php echo "foo";');

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->method('getDirectoryRead')->with(DirectoryList::ROOT)->willReturn($reader);

        $classStub = new ClassStub($componentRegistrar, $filesystem, 'Yireo_Foobar', 'Yireo\Foobar\Example');
        $this->assertSame('<?php echo "foo";', $classStub->getContents());
    }

    public function testGetClassMethods()
    {
        $classStub = $this->createClassStub('Yireo_TestGenerator', ClassStub::class);
        $methodNames = array_map(fn ($method) => $method->getName(), $classStub->getClassMethods());
        $this->assertContains('getRelativeNamespace', $methodNames);
        $this->assertSame(ClassStub::class, $classStub->getReflection()->getName());
    }

    private function createClassStub(string $moduleName, string $className): ClassStub
    {
        return new ClassStub(
            $this->createMock(ComponentRegistrar::class),
            $this->createMock(Filesystem::class),
            $moduleName,
            $className
        );
    }
}
