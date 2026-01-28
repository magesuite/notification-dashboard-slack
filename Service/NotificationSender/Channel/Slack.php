<?php

declare(strict_types=1);

namespace MageSuite\NotificationDashboardSlack\Service\NotificationSender\Channel;

class Slack
{
    protected const SLACK_HERE_PREFIX = '<!here>';
    protected const CONNECTION_TIMEOUT = 30;

    protected \GuzzleHttp\ClientFactory $clientFactory;

    protected \MageSuite\NotificationDashboardSlack\Helper\Configuration $configuration;

    protected \Magento\Framework\Serialize\Serializer\Json $serializer;

    protected \MageSuite\NotificationDashboard\Logger\Logger $logger;

    public function __construct(
        \GuzzleHttp\ClientFactory $clientFactory,
        \MageSuite\NotificationDashboardSlack\Helper\Configuration $configuration,
        \Magento\Framework\Serialize\Serializer\Json $serializer,
        \MageSuite\NotificationDashboard\Logger\Logger $logger
    ) {
        $this->clientFactory = $clientFactory;
        $this->configuration = $configuration;
        $this->serializer = $serializer;
        $this->logger = $logger;
    }

    public function send($notification, $channelsData)
    {
        $webhookUrl = $this->configuration->getSlackWebhookUrl();

        if (empty($webhookUrl)) {
            return;
        }

        $client = $this->clientFactory->create();

        $payload = [
            'username' => $this->configuration->getSlackUsername(),
            'icon_emoji' => $this->configuration->getSlackIconEmoji(),
            'attachments' => [
                'fallback' => (string)$notification->getMessage(),
                'fields' => [
                    'title' => (string)$notification->getTitle(),
                    'text' => (string)$notification->getMessage(),
                    'color' => 'danger'
                ]
            ]
        ];

        foreach ($channelsData as $channelData) {
            $channel = $channelData->getChannel();
            $collectorUser = $channelData->getCollectorUser();

            if (empty($channel)) {
                continue;
            }

            $payload['channel'] = $channel;

            if ($collectorUser['slack_add_here']) {
                $payload['attachments']['fields']['text'] = sprintf('%s %s', self::SLACK_HERE_PREFIX, $payload['attachments']['fields']['text']);
            }

            try {
                $client->post($webhookUrl, [
                    'timeout' => self::CONNECTION_TIMEOUT,
                    'body' => $this->serializer->serialize(array_filter($payload))
                ]);

                if ($this->configuration->isDebugModeEnabled()) {
                    $this->logger->info(sprintf('Slack notification payload: %s', var_export($payload, true)));
                }
            } catch (\GuzzleHttp\Exception\GuzzleException $e) {
                $this->logger->error($e->getMessage());
            }
        }
    }
}
