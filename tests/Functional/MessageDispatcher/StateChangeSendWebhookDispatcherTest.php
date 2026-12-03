<?php

declare(strict_types=1);

namespace App\Tests\Functional\MessageDispatcher;

use App\Entity\Job;
use App\Enum\ApplicationState as ApplicationStateEnum;
use App\Enum\CompilationState;
use App\Enum\EventDeliveryState;
use App\Enum\ExecutionState;
use App\Event\ApplicationStateChangedEvent;
use App\Event\NotifiableApplicationStateChangedEvent;
use App\Model\ApplicationState;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Webhook\Messenger\SendWebhookMessage;

class StateChangeSendWebhookDispatcherTest extends WebTestCase
{
    use MockeryPHPUnitIntegration;

    public function testNotifiableApplicationStateChangedEventSendWebbookMessageUsesJobNotifySecret(): void
    {
        $eventDispatcher = self::getContainer()->get(EventDispatcherInterface::class);
        \assert($eventDispatcher instanceof EventDispatcherInterface);

        $notifySecret = md5((string) rand());

        $job = new Job(
            md5((string) rand()),
            md5((string) rand()),
            md5((string) rand()),
            rand(),
            [],
            'https://example.com/notify',
            $notifySecret,
        );

        $applicationState = new ApplicationState(
            ApplicationStateEnum::AWAITING,
            CompilationState::AWAITING,
            ExecutionState::AWAITING,
            EventDeliveryState::AWAITING,
        );

        $applicationStateChangedEvent = new ApplicationStateChangedEvent($applicationState);

        $event = new NotifiableApplicationStateChangedEvent($job, $applicationStateChangedEvent);

        $eventDispatcher->dispatch($event);

        $messengerTransport = self::getContainer()->get('messenger.transport.async');
        \assert($messengerTransport instanceof InMemoryTransport);

        $transportQueue = $messengerTransport->getSent();
        self::assertCount(1, $transportQueue);

        $message = $transportQueue[0]->getMessage();
        self::assertInstanceOf(SendWebhookMessage::class, $message);
        self::assertSame($message->getSubscriber()->getSecret(), $job->getStateNotifyToken());
    }
}
