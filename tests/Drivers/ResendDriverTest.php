<?php

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Resend\Client;
use Resend\Contracts\Transporter;
use Resend\Exceptions\ErrorException;
use Resend\Transporters\HttpTransporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;
use Resend\ValueObjects\Transporter\Payload;
use Spatie\Newsletter\Drivers\ResendDriver;
use Spatie\Newsletter\Facades\Newsletter;

beforeEach(function () {
    $this->routes = new ArrayObject;
    $this->requests = new ArrayObject;

    $transporter = new class($this->routes, $this->requests) implements Transporter
    {
        public function __construct(private ArrayObject $routes, private ArrayObject $requests) {}

        public function request(Payload $payload): array
        {
            $request = $payload->toRequest(BaseUri::from('api.resend.com'), Headers::withAuthorization(ApiKey::from('re_test')));
            $body = (string) $request->getBody();

            $this->requests[] = trim($request->getMethod().' '.$request->getRequestTarget().' '.(in_array($body, ['[]', '{}'], true) ? '' : $body));

            $key = $request->getMethod().' '.$request->getUri()->getPath();
            $response = $this->routes[$key] ?? throw new LogicException("Unexpected request: {$key}");
            $response = $response instanceof Closure ? $response() : $response;

            return $response instanceof Throwable ? throw $response : $response;
        }
    };

    config()->set('newsletter', [
        'driver' => ResendDriver::class,
        'driver_arguments' => [
            'api_key' => 're_test',
            'endpoint' => null,
            'client' => new Client($transporter),
        ],
        'default_list_name' => 'subscribers',
        'lists' => [
            'subscribers' => ['id' => 'seg_1'],
            'customers' => ['id' => 'seg_2'],
        ],
    ]);

    $this->email = 'user+tag/#?%@example.com';
    $this->path = '/contacts/user%2Btag%2F%23%3F%25%40example.com';
    $this->contact = [
        'object' => 'contact',
        'id' => 'c_1',
        'email' => $this->email,
        'first_name' => 'Jane',
        'unsubscribed' => false,
    ];
    $this->segments = fn (string ...$ids) => [
        'object' => 'list',
        'has_more' => false,
        'data' => array_map(fn (string $id) => ['object' => 'segment', 'id' => $id], $ids),
    ];
    $this->error = fn (int $status, string $message) => new ErrorException([
        'statusCode' => $status,
        'name' => 'error',
        'message' => $message,
    ]);
});

it('resolves the Resend client through the Laravel service provider', function () {
    config()->set('newsletter.driver_arguments.client', null);

    expect(Newsletter::getApi())->toBeInstanceOf(Client::class);
});

it('creates a contact and adds it to the segment', function (string $listName, string $segmentId) {
    $this->routes['POST /contacts'] = ['object' => 'contact', 'id' => 'c_1'];
    $this->routes["POST /contacts/c_1/segments/{$segmentId}"] = ['id' => $segmentId];
    $this->routes["GET {$this->path}"] = $this->contact;

    $member = Newsletter::subscribe($this->email, ['first_name' => 'Jane'], $listName, ['properties' => ['plan' => 'pro']]);

    expect($member)->toBe($this->contact)
        ->and(Newsletter::lastActionSucceeded())->toBeTrue()
        ->and(Newsletter::getLastError())->toBeFalse()
        ->and($this->requests->getArrayCopy())->toBe([
            'POST /contacts '.json_encode([
                'properties' => ['plan' => 'pro'],
                'first_name' => 'Jane',
                'email' => $this->email,
                'unsubscribed' => false,
            ]),
            "POST /contacts/c_1/segments/{$segmentId}",
            "GET {$this->path}",
        ]);
})->with([
    'default list' => ['', 'seg_1'],
    'named list' => ['customers', 'seg_2'],
]);

it('keeps the email and subscription state authoritative over extra fields', function () {
    $this->routes['POST /contacts'] = ['object' => 'contact', 'id' => 'c_1'];
    $this->routes['POST /contacts/c_1/segments/seg_1'] = ['id' => 'seg_1'];
    $this->routes["GET {$this->path}"] = $this->contact;

    Newsletter::subscribe($this->email, ['email' => 'other@example.com'], '', ['unsubscribed' => true]);

    expect($this->requests[0])->toBe('POST /contacts '.json_encode(['unsubscribed' => false, 'email' => $this->email]));
});

it('creates an unknown contact when subscribing or updating', function () {
    $lookups = [($this->error)(404, 'Contact not found'), $this->contact];
    $this->routes["GET {$this->path}"] = function () use (&$lookups) {
        return array_shift($lookups);
    };
    $this->routes['POST /contacts'] = ['object' => 'contact', 'id' => 'c_1'];
    $this->routes['POST /contacts/c_1/segments/seg_1'] = ['id' => 'seg_1'];

    expect(Newsletter::subscribeOrUpdate($this->email, ['first_name' => 'Jane']))->toBe($this->contact)
        ->and(Newsletter::lastActionSucceeded())->toBeTrue()
        ->and($this->requests->getArrayCopy())->toBe([
            "GET {$this->path}",
            'POST /contacts '.json_encode(['first_name' => 'Jane', 'unsubscribed' => false, 'email' => $this->email]),
            'POST /contacts/c_1/segments/seg_1',
            "GET {$this->path}",
        ]);
});

it('updates an existing contact without clearing its global opt-out', function (array $segments, bool $added) {
    $this->routes["GET {$this->path}"] = ['unsubscribed' => true] + $this->contact;
    $this->routes["PATCH {$this->path}"] = ['object' => 'contact', 'id' => 'c_1'];
    $this->routes['GET /contacts/c_1/segments'] = ($this->segments)(...$segments);
    $this->routes['POST /contacts/c_1/segments/seg_1'] = ['id' => 'seg_1'];

    expect(Newsletter::subscribeOrUpdate($this->email, ['first_name' => 'Jane'], options: ['unsubscribed' => false]))->toBe(['unsubscribed' => true] + $this->contact)
        ->and($this->requests->getArrayCopy())
        ->toContain("PATCH {$this->path} ".json_encode(['first_name' => 'Jane']))
        ->and(in_array('POST /contacts/c_1/segments/seg_1', $this->requests->getArrayCopy(), true))->toBe($added);
})->with([
    'already in the segment' => [['seg_1'], false],
    'in another segment' => [['seg_2'], true],
]);

it('adds an existing contact to a segment without requiring contact fields', function () {
    $this->routes["GET {$this->path}"] = $this->contact;
    $this->routes['GET /contacts/c_1/segments'] = ($this->segments)('seg_2');
    $this->routes['POST /contacts/c_1/segments/seg_1'] = ['id' => 'seg_1'];

    expect(Newsletter::subscribeOrUpdate($this->email))->toBe($this->contact)
        ->and(Newsletter::lastActionSucceeded())->toBeTrue()
        ->and($this->requests->getArrayCopy())->toBe([
            "GET {$this->path}",
            'GET /contacts/c_1/segments?limit=100',
            'POST /contacts/c_1/segments/seg_1',
            "GET {$this->path}",
        ]);
});

it('removes only the selected segment and keeps the contact', function (string $listName, string $segmentId) {
    $this->routes["DELETE {$this->path}/segments/{$segmentId}"] = ['id' => $segmentId, 'deleted' => true];
    $this->routes["GET {$this->path}"] = $this->contact;

    expect(Newsletter::unsubscribe($this->email, $listName))->toBe($this->contact)
        ->and(Newsletter::lastActionSucceeded())->toBeTrue()
        ->and($this->requests->getArrayCopy())->toBe([
            "DELETE {$this->path}/segments/{$segmentId}",
            "GET {$this->path}",
        ]);
})->with([
    'default list' => ['', 'seg_1'],
    'named list' => ['customers', 'seg_2'],
]);

it('deletes only the selected segment membership using the encoded email', function (string $listName, string $segmentId) {
    $this->routes["DELETE {$this->path}/segments/{$segmentId}"] = ['id' => $segmentId, 'deleted' => true];

    expect(Newsletter::delete($this->email, $listName))->toBeTrue()
        ->and(Newsletter::lastActionSucceeded())->toBeTrue()
        ->and($this->requests->getArrayCopy())->toBe(["DELETE {$this->path}/segments/{$segmentId}"]);
})->with([
    'default list' => ['', 'seg_1'],
    'named list' => ['customers', 'seg_2'],
]);

it('scopes member lookups to the default or named list', function (string $method, string $listName, array $segments, bool $found) {
    $this->routes["GET {$this->path}"] = $this->contact;
    $this->routes['GET /contacts/c_1/segments'] = ($this->segments)(...$segments);

    expect((bool) Newsletter::$method($this->email, $listName))->toBe($found)
        ->and(Newsletter::lastActionSucceeded())->toBeTrue();
})->with(['getMember', 'hasMember', 'isSubscribed'])->with([
    'default present' => ['', ['seg_2', 'seg_1'], true],
    'default absent' => ['', ['seg_2'], false],
    'named present' => ['customers', ['seg_2'], true],
    'named absent' => ['customers', [], false],
]);

it('distinguishes segment membership from permission to send email', function () {
    $this->routes["GET {$this->path}"] = ['unsubscribed' => true] + $this->contact;
    $this->routes['GET /contacts/c_1/segments'] = ($this->segments)('seg_1');

    expect(Newsletter::hasMember($this->email))->toBeTrue()
        ->and(Newsletter::isSubscribed($this->email))->toBeFalse();
});

it('follows segment pages when checking membership', function () {
    $pages = [
        ['has_more' => true] + ($this->segments)('seg_2'),
        ($this->segments)('seg_1'),
    ];
    $this->routes["GET {$this->path}"] = $this->contact;
    $this->routes['GET /contacts/c_1/segments'] = function () use (&$pages) {
        return array_shift($pages);
    };

    expect(Newsletter::hasMember($this->email))->toBeTrue()
        ->and($this->requests->getArrayCopy())->toBe([
            "GET {$this->path}",
            'GET /contacts/c_1/segments?limit=100',
            'GET /contacts/c_1/segments?limit=100&after=seg_2',
        ]);
});

it('treats an unknown contact as an answer instead of an error', function () {
    $this->routes["GET {$this->path}"] = ($this->error)(404, 'Contact not found');

    expect(Newsletter::getMember($this->email))->toBeFalse()
        ->and(Newsletter::lastActionSucceeded())->toBeTrue();
});

it('reports API failures and clears the error after a successful action', function (string $method, string $route) {
    $this->routes["{$route} {$this->path}"] = ($this->error)(500, 'Request failed');
    $this->routes['POST /contacts'] = ($this->error)(422, 'Request failed');
    $this->routes["DELETE {$this->path}/segments/seg_1"] = ($this->error)(500, 'Request failed');

    expect(Newsletter::$method($this->email))->toBeFalse()
        ->and(Newsletter::lastActionSucceeded())->toBeFalse()
        ->and(Newsletter::getLastError())->toBe('Request failed');

    $this->routes["GET {$this->path}"] = $this->contact;
    $this->routes['GET /contacts/c_1/segments'] = ($this->segments)('seg_1');

    expect(Newsletter::getMember($this->email))->toBeArray()
        ->and(Newsletter::lastActionSucceeded())->toBeTrue()
        ->and(Newsletter::getLastError())->toBeFalse();
})->with([
    ['subscribe', 'POST'],
    ['subscribeOrUpdate', 'GET'],
    ['unsubscribe', 'DELETE'],
    ['getMember', 'GET'],
    ['delete', 'DELETE'],
]);

it('reports transport failures', function () {
    $this->routes["GET {$this->path}"] = new RuntimeException('Connection failed');

    expect(Newsletter::getMember($this->email))->toBeFalse()
        ->and(Newsletter::lastActionSucceeded())->toBeFalse()
        ->and(Newsletter::getLastError())->toBe('Connection failed');
});

it('reports errors from the real SDK HTTP transporter', function (Response|Exception $response, bool $succeeded) {
    $transporter = new HttpTransporter(
        new HttpClient(['handler' => HandlerStack::create(new MockHandler([$response]))]),
        BaseUri::from('api.resend.com'),
        Headers::withAuthorization(ApiKey::from('re_test')),
    );
    config()->set('newsletter.driver_arguments.client', new Client($transporter));

    expect(Newsletter::getMember($this->email))->toBeFalse()
        ->and(Newsletter::lastActionSucceeded())->toBe($succeeded);

    if (! $succeeded) {
        expect(Newsletter::getLastError())->toBeString()->not->toBeEmpty();
    }
})->with([
    'missing contact' => [new Response(404, ['Content-Type' => 'application/json'], '{"statusCode":404,"name":"not_found","message":"Contact not found"}'), true],
    'invalid API key' => [new Response(401, ['Content-Type' => 'application/json'], '{"statusCode":401,"name":"validation_error","message":"API key is invalid"}'), false],
    'rate limit' => [new Response(429, ['Content-Type' => 'application/json'], '{"statusCode":429,"name":"rate_limit_exceeded","message":"Too many requests"}'), false],
    'server error' => [new Response(500, ['Content-Type' => 'application/json'], '{"statusCode":500,"name":"internal_server_error","message":"Request failed"}'), false],
    'invalid JSON' => [new Response(200, ['Content-Type' => 'application/json'], '{'), false],
    'connection error' => [new ConnectException('Connection failed', new Request('GET', 'https://api.resend.com/contacts')), false],
]);

it('preserves errors when segment changes or follow-up lookups fail', function (string $method, string $failedRoute) {
    $this->routes['POST /contacts'] = ['object' => 'contact', 'id' => 'c_1'];
    $this->routes['POST /contacts/c_1/segments/seg_1'] = ['id' => 'seg_1'];
    $this->routes["DELETE {$this->path}/segments/seg_1"] = ['id' => 'seg_1', 'deleted' => true];
    $this->routes["GET {$this->path}"] = $this->contact;
    $this->routes['GET /contacts/c_1/segments'] = ($this->segments)('seg_2');
    $this->routes[$failedRoute === 'lookup' ? "GET {$this->path}" : $failedRoute] = ($this->error)(500, 'Request failed');

    expect(Newsletter::$method($this->email))->toBeFalse()
        ->and(Newsletter::lastActionSucceeded())->toBeFalse()
        ->and(Newsletter::getLastError())->toBe('Request failed');
})->with([
    'subscribe segment failure' => ['subscribe', 'POST /contacts/c_1/segments/seg_1'],
    'upsert segment failure' => ['subscribeOrUpdate', 'POST /contacts/c_1/segments/seg_1'],
    'membership lookup failure' => ['getMember', 'GET /contacts/c_1/segments'],
    'subscribe follow-up failure' => ['subscribe', 'lookup'],
    'unsubscribe follow-up failure' => ['unsubscribe', 'lookup'],
]);

it('rejects invalid list configuration before sending a request', function (string $method, string $listName, mixed $segmentId) {
    config()->set('newsletter.lists.subscribers.id', $segmentId);

    expect(Newsletter::$method($this->email, listName: $listName))->toBeFalse()
        ->and(Newsletter::lastActionSucceeded())->toBeFalse()
        ->and(Newsletter::getLastError())->toBeString()->not->toBeEmpty()
        ->and($this->requests)->toBeEmpty();
})->with(['subscribe', 'subscribeOrUpdate', 'unsubscribe', 'delete', 'getMember'])->with([
    'unknown list' => ['missing', 'seg_1'],
    'missing id' => ['', null],
    'empty id' => ['', ''],
    'non-string id' => ['', 42],
]);
