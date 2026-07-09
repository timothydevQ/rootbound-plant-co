<?php

namespace Rootbound\Tests\Support;

use Rootbound\Core\Security\KeyValueStore;

final class MemoryStore implements KeyValueStore {
	/** @var array<string,mixed> */
	public array $data = array();
