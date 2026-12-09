final class TestController extends AbstractController
{
    public function testJson(): Response
    {
        return $this->json(['mvc' => true]);
    }

    public function testEscape(): string
    {
        return $this->escape('<script>');
    }
}

$controller = new TestController();

check('Controller JSON', function () use ($controller): bool {
    $response = $controller->testJson();

    return $response->getStatusCode() === 200;
});

check('Controller XSS', function () use ($controller): bool {
    return $controller->testEscape() === '&lt;script&gt;';
});