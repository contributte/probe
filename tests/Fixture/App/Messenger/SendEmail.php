<?php declare(strict_types = 1);

namespace Tests\Fixture\App\Messenger;

final class SendEmail
{

	public function __construct(
		public readonly string $email,
	)
	{
	}

}
