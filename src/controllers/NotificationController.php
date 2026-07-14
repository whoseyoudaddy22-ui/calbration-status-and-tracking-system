<?php

class NotificationController
{
    public function __construct(
        private NotificationService $notificationService,
        private NotificationLog $notificationLog,
        private LineMessagingService $lineMessagingService
    ) {
    }

    public function run(): array
    {
        $summary = $this->notificationService->run();
        $summary['line_configured'] = $this->lineMessagingService->isConfigured();

        return ['status' => 200, 'body' => ['success' => true, 'data' => $summary]];
    }

    public function log(): array
    {
        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->notificationLog->findAll()]];
    }
}
