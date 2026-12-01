<?php

declare(strict_types=1);

namespace Faridibin\Paystack;

use Faridibin\Paystack\Contracts\{ClientInterface, PaystackInterface, Services\ServiceInterface};
use Faridibin\Paystack\Exceptions\PaystackException;
use Faridibin\Paystack\Support\ClientOptions;
use LogicException;

/**
 * The main Paystack SDK entry point.
 *
 * Provides access to all Paystack API services via dynamic method calls.
 * Services are lazily resolved and cached on first access.
 *
 * @see \Faridibin\Paystack\Contracts\PaystackInterface
 */
final class Paystack implements PaystackInterface
{
    /**
     * The services container.
     *
     * @var array
     */
    private array $services = [];

    /**
     * Service mappings.
     *
     * @var array<string, array>
     */
    private array $serviceMap = [
        'health' => [
            Health::class,
            Contracts\HealthInterface::class
        ],
    ];

    /**
     * The HTTP client every service uses.
     */
    private ClientInterface $client;

    /**
     * Paystack constructor.
     *
     * Without a secret key the SDK still works for Paystack's public endpoints
     * (banks, countries, states, card BINs); any other call throws
     * MissingSecretKeyException.
     *
     * @param string|null $secretKey Secret key, or null for a keyless client. Ignored when $client is given.
     * @param ClientInterface|null $client A ready-made client (e.g. the Laravel HTTP client).
     * @param ClientOptions|array $options Transport options for the default client; see Client::__construct().
     */
    public function __construct(
        #[\SensitiveParameter] ?string $secretKey = null,
        ?ClientInterface $client = null,
        ClientOptions|array $options = [],
    ) {
        $this->client = $client ?? new Client($secretKey, options: $options);
    }

    /**
     * The HTTP client this SDK instance sends requests through.
     *
     * @return ClientInterface
     */
    public function getClient(): ClientInterface
    {
        return $this->client;
    }

    /**
     * Whether this instance has a secret key (keyless instances can only call public endpoints).
     *
     * @return bool
     */
    public function hasSecretKey(): bool
    {
        return $this->client->getSecretKey() !== null;
    }

    /**
     * An SDK instance must never be serialized: its client holds a secret key.
     *
     * In queued jobs, store an identifier (e.g. a workspace id) and build the
     * client inside handle().
     *
     * @return array Never returns; always throws.
     * @throws LogicException
     */
    public function __serialize(): array
    {
        throw new LogicException(
            "A Paystack instance cannot be serialized because its client holds a secret key. Store an identifier instead (e.g. a workspace id) and build the client where it is used."
        );
    }

    /**
     * Dynamically handle service calls.
     *
     * @param string $name
     * @param array $arguments
     * @return ServiceInterface
     * @throws \RuntimeException
     */
    public function __call(string $name, array $arguments): ServiceInterface
    {
        if (isset($this->serviceMap[$name])) {
            [$serviceClass, $interfaceClass] = $this->serviceMap[$name];

            return $this->resolveService($serviceClass, $interfaceClass, $arguments);
        }

        throw new PaystackException("Service [$name] not found.");
    }

    /**
     * Register a new service.
     *
     * @param string $name The service alias (e.g. 'transactions')
     * @param string $serviceClass The fully-qualified service class name
     * @param string $interfaceClass The fully-qualified interface class name
     * @return static
     */
    public function registerService(string $name, string $serviceClass, string $interfaceClass): static
    {
        $this->serviceMap[$name] = [$serviceClass, $interfaceClass];

        return $this;
    }

    /**
     * Register multiple services at once.
     *
     * @param array<string, array{0: string, 1: string}> $services Map of alias => [serviceClass, interfaceClass]
     * @return static
     */
    public function registerServices(array $services): static
    {
        foreach ($services as $name => [$serviceClass, $interfaceClass]) {
            $this->registerService($name, $serviceClass, $interfaceClass);
        }

        return $this;
    }

    /**
     * Resolve a service instance.
     *
     * @param string $class
     * @param string $interface
     * @param array $arguments
     * @return ServiceInterface
     */
    private function resolveService(string $class, string $interface, array $arguments): ServiceInterface
    {
        if (!isset($this->services[$class])) {
            $this->services[$class] = new $class(
                client: $this->client
            );
        }

        return $this->services[$class];
    }
}
