// The customer's page is plain HTML from Laravel. jQuery only does what the
// page can't: keep the total right as extras are ticked, and stop double taps.
import $ from 'jquery';
import { money, quoteTotals } from './lib/money';

$(() => {
    const $form = $('#answer');

    const lines = () => $('[data-line]').map((_, row) => {
        const $row = $(row);
        const $tick = $row.find('input[type=checkbox]');
        return {
            quantity_hundredths: Number($row.data('quantity')),
            unit_price_cents: Number($row.data('price')),
            is_selected: $tick.length ? $tick.prop('checked') : $row.data('selected') === 1,
        };
    }).get();

    const refresh = () => {
        const totals = quoteTotals(lines(), Number($form.data('gst')));
        $('#subtotal').text(money(totals.subtotal));
        $('#gst').text(money(totals.gst));
        $('#total, #accept-total').text(money(totals.total));
        $('[data-line]').each((_, row) => {
            const $tick = $(row).find('input[type=checkbox]');
            if ($tick.length) $(row).toggleClass('is-off', !$tick.prop('checked'));
        });
    };

    if ($form.length) {
        $form.on('change', 'input[type=checkbox]', refresh);
        // Browsers restore ticks after Back, so work the total out again.
        $(window).on('pageshow', refresh);
        refresh();

        $form.on('submit', () => {
            // After this tick, so the pressed button's value is still sent.
            setTimeout(() => $form.find('button').prop('disabled', true));
        });
        $(window).on('pageshow', () => $form.find('button').prop('disabled', false));
    }
});
