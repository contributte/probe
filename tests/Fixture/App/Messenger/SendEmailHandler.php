<?php declare(strict_types = 1);

namespace Tests\Fixture\App\Messenger;

final class SendEmailHandler
{

	public function __invoke(SendEmail $message): void
	{
		// Intentionally empty test handler.
	}

}
