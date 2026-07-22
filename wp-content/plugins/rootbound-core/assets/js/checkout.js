/* Gift card apply/remove at checkout (re-renders through WooCommerce's update_checkout). */
(function ($) {
  'use strict';
  const cfg = window.RootboundCheckout;
  if (!cfg) return;

  const say = (text, ok) => $('.rb-giftcard__msg').text(text).toggleClass('is-error', !ok);
