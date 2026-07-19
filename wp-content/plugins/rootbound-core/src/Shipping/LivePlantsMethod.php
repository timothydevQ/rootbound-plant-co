<?php
/**
 * "Live plant delivery" shipping method.
 *
 * Rate = boxes (from pot sizes) × zone price (origin→destination distance) + seasonal
 * protection per box (heat pack / insulated liner). The rate label tells the customer
 * when the order ships and when it should arrive — the #1 question for live plants.
 *
 * @package Rootbound\Core
 */

namespace Rootbound\Core\Shipping;
