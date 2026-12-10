$(function () {
    if (typeof $.fn.sortable !== 'function') return;

    $('.dblist table.sortable > tbody').each(function () {
        const body = $(this);
        if (body.sortable('instance')) return;

        const list = body.closest('.dblist');
        const tableName = list.children('#dbtable').text();
        body.on('mouseenter mouseleave', 'tr', function (event) {
            $(this).toggleClass('hover', event.type === 'mouseenter');
        });
        body.sortable({
            handle: '.handle',
            update: function () {
                const ids = body.children('tr[id]').map(function () {
                    return this.id;
                }).get();
                const query = $.param({
                    action: 'system',
                    subaction: 'reorder',
                    table: tableName,
                    dblist: ids
                });
                $('#AjaxResult').load(URLroot + 'system/ajax/ajaxRequest.php?' + query);
            }
        }).disableSelection();
    });
});
