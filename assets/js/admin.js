(function ($) {
    'use strict';

    $('#wcqpc_add_btn').on('click', function () {
        const wrap = $('.wcqpc-metabox-wrap');
        const notice = $('#wcqpc_notice');
        notice.text('');

        const data = {
            action: 'wcqpc_create_campaign',
            nonce: wcqpcData.nonce,
            product_id: wrap.data('product-id'),
            campaign_name: $('#wcqpc_name').val().trim(),
            slug: $('#wcqpc_slug').val().trim(),
            coupon_code: $('#wcqpc_coupon').val(),
            expiry_date: $('#wcqpc_expiry').val(),
            fallback_url: $('#wcqpc_fallback').val().trim()
        };

        if (!data.campaign_name || !data.slug) {
            notice.text('Please enter both Campaign Name and Short URL Slug.');
            return;
        }

        $.post(wcqpcData.ajaxUrl, data, function (res) {
            if (res.success) {
                $('.wcqpc-empty-row').remove();
                $('#wcqpc_campaign_rows').prepend(res.data.row_html);
                $('#wcqpc_name, #wcqpc_slug, #wcqpc_expiry, #wcqpc_fallback').val('');
                $('#wcqpc_coupon').val('');
            } else {
                notice.text(res.data && res.data.message ? res.data.message : 'Error creating campaign.');
            }
        });
    });

    $(document).on('click', '.wcqpc-delete-btn', function () {
        if (!confirm('Delete this QR campaign and its scan logs?')) return;
        const row = $(this).closest('tr');
        const id = $(this).data('id');

        $.post(wcqpcData.ajaxUrl, {
            action: 'wcqpc_delete_campaign',
            nonce: wcqpcData.nonce,
            id: id
        }, function (res) {
            if (res.success) {
                row.remove();
            }
        });
    });

    $(document).on('click', '.wcqpc-toggle-status', function () {
        const btn = $(this);
        const id = btn.data('id');
        const status = btn.data('status');

        $.post(wcqpcData.ajaxUrl, {
            action: 'wcqpc_toggle_campaign',
            nonce: wcqpcData.nonce,
            id: id,
            status: status
        }, function (res) {
            if (res.success) {
                const next = res.data.status;
                btn.data('status', next);
                const badge = btn.find('.wcqpc-badge');
                badge.removeClass('wcqpc-badge-active wcqpc-badge-paused').addClass('wcqpc-badge-' + next);
                badge.text(next.charAt(0).toUpperCase() + next.slice(1));
            }
        });
    });

    // Generate printable labeled QR card PNG with descriptive filename.
    $(document).on('click', '.wcqpc-download-qr', function () {
        const url = $(this).data('url');
        const slug = $(this).data('slug');
        const label = $(this).data('label');

        const tempDiv = document.createElement('div');
        new QRCode(tempDiv, {
            text: url,
            width: 300,
            height: 300,
            correctLevel: QRCode.CorrectLevel.H
        });

        setTimeout(function () {
            const qrCanvas = tempDiv.querySelector('canvas');
            if (!qrCanvas) return;

            const card = document.createElement('canvas');
            card.width = 360;
            card.height = 420;
            const ctx = card.getContext('2d');

            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, card.width, card.height);
            ctx.strokeStyle = '#E2E8F0';
            ctx.lineWidth = 4;
            ctx.strokeRect(2, 2, card.width - 4, card.height - 4);

            ctx.drawImage(qrCanvas, 30, 24, 300, 300);

            ctx.fillStyle = '#1D2327';
            ctx.font = 'bold 16px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(label, card.width / 2, 358);

            ctx.fillStyle = '#2271B1';
            ctx.font = '13px monospace';
            ctx.fillText('/qr/' + slug, card.width / 2, 386);

            const link = document.createElement('a');
            link.download = 'qr-campaign-' + slug + '.png';
            link.href = card.toDataURL('image/png');
            link.click();
        }, 120);
    });
})(jQuery);
