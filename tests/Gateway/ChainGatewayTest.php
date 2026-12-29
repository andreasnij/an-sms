<?php

namespace AnSms\Tests\Gateway;

use AnSms\Exception\ReceiveException;
use AnSms\Exception\SendException;
use AnSms\Gateway\ChainGateway;
use AnSms\Gateway\GatewayInterface;
use AnSms\Gateway\NullGateway;
use AnSms\Message\Message;
use AnSms\Message\MessageInterface;
use LogicException;
use PHPUnit\Framework\TestCase;

class ChainGatewayTest extends TestCase
{
    public function testStopsAfterFirstSuccess(): void
    {
        $message = Message::create('46700123001', 'Hello!');
        $primary = $this->createMock(GatewayInterface::class);
        $fallback = $this->createMock(GatewayInterface::class);
        $unused = $this->createMock(GatewayInterface::class);

        $primary->expects($this->once())->method('sendMessage')
            ->with($this->identicalTo($message))
            ->willThrowException(new SendException('Invalid credentials'));
        $fallback->expects($this->once())->method('sendMessage')
            ->with($this->identicalTo($message))
            ->willReturnCallback(static function (MessageInterface $message): void {
                $message->setId('tracking-id');
            });
        $unused->expects($this->never())->method('sendMessage');

        $gateway = new ChainGateway($primary, $fallback, $unused);
        $gateway->sendMessage($message);

        $this->assertSame('tracking-id', $message->getId());
    }

    public function testThrowsLastSendExceptionWhenAllGatewaysFail(): void
    {
        $primary = $this->createMock(GatewayInterface::class);
        $secondary = $this->createMock(GatewayInterface::class);
        $fallback = $this->createMock(GatewayInterface::class);
        $lastError = new SendException('Insufficient credit');
        $primary->expects($this->once())->method('sendMessage')->willThrowException(new SendException());
        $secondary->expects($this->once())->method('sendMessage')->willThrowException(new SendException());
        $fallback->expects($this->once())->method('sendMessage')->willThrowException($lastError);

        $gateway = new ChainGateway($primary, $secondary, $fallback);
        try {
            $gateway->sendMessage(Message::create('46700123001', 'Hello!'));
            $this->fail('Expected a send exception');
        } catch (SendException $e) {
            $this->assertSame($lastError, $e);
        }
    }

    public function testDoesNotRetryOtherExceptions(): void
    {
        $primary = $this->createMock(GatewayInterface::class);
        $fallback = $this->createMock(GatewayInterface::class);
        $primary->expects($this->once())->method('sendMessage')->willThrowException(new LogicException());
        $fallback->expects($this->never())->method('sendMessage');

        $this->expectException(LogicException::class);
        $gateway = new ChainGateway($primary, $fallback);
        $gateway->sendMessage(Message::create('46700123001', 'Hello!'));
    }

    public function testRetriesOnlyTheFailedMessageAndRestartsAtThePrimary(): void
    {
        $first = Message::create('46700123001', 'First');
        $second = Message::create('46700123002', 'Second');
        $third = Message::create('46700123003', 'Third');
        $primary = $this->createMock(GatewayInterface::class);
        $fallback = $this->createMock(GatewayInterface::class);
        $primary->expects($this->exactly(3))->method('sendMessage')
            ->willReturnCallback(static function (MessageInterface $message) use ($second): void {
                if ($message === $second) {
                    throw new SendException();
                }
                $message->setId('primary');
            });
        $fallback->expects($this->once())->method('sendMessage')->with($this->identicalTo($second));

        $gateway = new ChainGateway($primary, $fallback);
        $gateway->sendMessages([$first, $second, $third]);

        $this->assertSame('primary', $first->getId());
        $this->assertSame('primary', $third->getId());
    }

    public function testStopsBatchWhenNoGatewayAcceptsAMessage(): void
    {
        $first = Message::create('46700123001', 'First');
        $second = Message::create('46700123002', 'Second');
        $primary = $this->createMock(GatewayInterface::class);
        $primary->expects($this->once())->method('sendMessage')
            ->with($this->identicalTo($first))
            ->willThrowException(new SendException());

        $this->expectException(SendException::class);
        (new ChainGateway($primary))->sendMessages([$first, $second]);
    }

    public function testRejectsIncomingMessages(): void
    {
        $this->expectException(ReceiveException::class);
        (new ChainGateway(new NullGateway()))->receiveMessage([]);
    }

    public function testRejectsDeliveryReports(): void
    {
        $this->expectException(ReceiveException::class);
        (new ChainGateway(new NullGateway()))->receiveDeliveryReport([]);
    }
}
