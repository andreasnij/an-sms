<?php declare(strict_types=1);

/**
 * An SMS library.
 *
 * @copyright Copyright (c) 2017 Andreas Nilsson
 * @license   MIT
 */

namespace AnSms\Gateway;

use AnSms\Exception\ReceiveException;
use AnSms\Exception\SendException;
use AnSms\Message\DeliveryReport\DeliveryReportInterface;
use AnSms\Message\MessageInterface;

/**
 * Sends a message through the first gateway that accepts it.
 */
class ChainGateway implements GatewayInterface
{
    /** @var non-empty-array<GatewayInterface> */
    private array $gateways;

    public function __construct(GatewayInterface $primary, GatewayInterface ...$fallbacks)
    {
        $this->gateways = [$primary, ...$fallbacks];
    }

    /**
     * @throws SendException
     */
    public function sendMessage(MessageInterface $message): void
    {
        foreach ($this->gateways as $index => $gateway) {
            try {
                $gateway->sendMessage($message);
                return;
            } catch (SendException $e) {
                if ($index === array_key_last($this->gateways)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @param MessageInterface[] $messages
     * @throws SendException
     */
    public function sendMessages(array $messages): void
    {
        foreach ($messages as $message) {
            $this->sendMessage($message);
        }
    }

    /**
     * Receiving cannot be routed safely because a chain has no way to know
     * which gateway owns an incoming callback.
     *
     * @param array<string, mixed> $data
     * @throws ReceiveException
     */
    public function receiveMessage(array $data): MessageInterface
    {
        throw new ReceiveException('Receive messages directly through the originating gateway');
    }

    /**
     * @param array<string, mixed> $data
     * @throws ReceiveException
     */
    public function receiveDeliveryReport(array $data): DeliveryReportInterface
    {
        throw new ReceiveException('Receive delivery reports directly through the originating gateway');
    }
}
