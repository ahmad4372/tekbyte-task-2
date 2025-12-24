(function ($) {
    if ($('#tekbyt-add-todo').length > 0) {
        $(document).on('submit', '#tekbyt-add-todo', function (event) {
            event.preventDefault();
            const todoBtn = $('#tekbyt-add-todo-btn');
            if (todoBtn.hasClass('updating-message')) {
                return false;
            }

            todoBtn.addClass('updating-message');
            createTodoWithREST($('#tekbyt-todo-title').val(), function (todo, err) {
                if (todo) {
                    location.reload();
                    console.log('Created:', todo);
                } else {
                    alert('Error:', err);
                    todoBtn.removeClass('updating-message');
                }
            });
        });
    }

    // Add click event for "Mark as Complete" buttons
    $(document).on('click', '.mark-todo-completed', function (event) {
        event.preventDefault();
        var $btn = $(this);
        var todoId = $btn.attr('data-id');
        if (!todoId) return;

        $btn.prop('disabled', true).text('Marking...');

        markTodoCompleted(todoId, function(success, err) {
            if (success) {
                location.reload();
            } else {
                alert('Error: ' + err);
                $btn.prop('disabled', false).text('Mark as Complete');
            }
        });
    });

    function createTodoWithREST(title, callback) {
        $.ajax({
            url: tekbytSettings.restUrl,
            method: 'POST',
            contentType: 'application/json',
            headers: {
                'X-WP-Nonce': tekbytSettings.nonce
            },
            data: JSON.stringify({
                title: title
            }),
            success: function (response) {
                if (typeof callback === 'function') {
                    callback(response, null);
                }
            },
            error: function (jqXHR, textStatus, errorThrown) {
                console.log({ jqXHR, textStatus, errorThrown });
                if (typeof callback === 'function') {
                    let err = jqXHR.responseJSON && jqXHR.responseJSON.message
                        ? jqXHR.responseJSON.message
                        : (errorThrown || textStatus);
                    callback(null, err);
                }
            }
        });
    }

    function markTodoCompleted(id, callback) {
        $.ajax({
            url: tekbytSettings.restUrl + '/' + encodeURIComponent(id),
            method: 'POST',
            contentType: 'application/json',
            headers: {
                'X-WP-Nonce': tekbytSettings.nonce
            },
            data: JSON.stringify({
                status: 'completed'
            }),
            success: function (response) {
                if (typeof callback === 'function') {
                    if (response && response.success) {
                        callback(true, null);
                    } else {
                        callback(false, 'Could not mark as completed.');
                    }
                }
            },
            error: function (jqXHR, textStatus, errorThrown) {
                console.log({ jqXHR, textStatus, errorThrown });
                if (typeof callback === 'function') {
                    let err = jqXHR.responseJSON && jqXHR.responseJSON.message
                        ? jqXHR.responseJSON.message
                        : (errorThrown || textStatus);
                    callback(false, err);
                }
            }
        });
    }
})(jQuery);