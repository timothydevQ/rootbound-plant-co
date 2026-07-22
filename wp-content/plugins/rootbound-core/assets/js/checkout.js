/* Gift card apply/remove at checkout (re-renders through WooCommerce's update_checkout). */
(function ($) {
  'use strict';
  const cfg = window.RootboundCheckout;
  if (!cfg) return;

  const say = (text, ok) => $('.rb-giftcard__msg').text(text).toggleClass('is-error', !ok);

  $(document.body).on('click', '[data-rb-gc-apply]', function () {
    const $btn = $(this);
    const code = $('#rb_gc_code').val().trim();
    if (!code) return say('Enter your gift card code.', false);
    $btn.prop('disabled', true);
    $.post(cfg.apply, { nonce: cfg.nonce, code })
      .done((res) => {
        if (res.success) {
          say(res.data.message, true);
          (window.dataLayer = window.dataLayer || []).push({ event: 'giftcard_applied' });
          $(document.body).trigger('update_checkout');
        } else {
          say(res.data.message, false);
        }
      })
      .fail((xhr) => say(xhr.responseJSON?.data?.message || 'Could not apply that card. Please try again.', false))
      .always(() => $btn.prop('disabled', false));
  });

  $(document.body).on('click', '[data-rb-gc-remove]', function () {
    $.post(cfg.remove, { nonce: cfg.nonce, id: $(this).data('rbGcRemove') })
      .always(() => $(document.body).trigger('update_checkout'));
  });

  // Gift note only shows when "This is a gift" is ticked.
  const toggleNote = () => $('.rb-gift__note').toggle($('#rb_is_gift').is(':checked'));
  $(document.body).on('change', '#rb_is_gift', toggleNote);
  toggleNote();
})(jQuery);
