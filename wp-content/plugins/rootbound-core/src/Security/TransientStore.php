<?php
/**
 * KeyValueStore backed by transients (Redis when the object cache is enabled).
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Security;

defined( 'ABSPATH' ) || exit;

final class TransientStore implements KeyValueStore {
