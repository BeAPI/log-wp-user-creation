/**
 * Admin JavaScript for Log WP User Creation plugin
 *
 * @package Log_WP_User_Creation
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Main plugin object
    var LWUC = {
        init: function() {
            this.bindEvents();
            this.initFilters();
        },

        bindEvents: function() {
            // Filter button
            $(document).on('click', '#lwuc-filter', this.filter);
            
            // Clear filters button
            $(document).on('click', '#lwuc-clear', this.clearFilters);
            
            // Clear logs button
            $(document).on('click', '#lwuc-clear-logs', this.clearLogs);
            
            // Clear blog logs button (network only)
            $(document).on('click', '#lwuc-clear-blog-logs', this.clearBlogLogs);
            
            // Modal close
            $(document).on('click', '.lwuc-modal-close', this.closeModal);
            
            // Show backtrace
            $(document).on('click', '.lwuc-show-backtrace', this.showBacktrace);
            
            // Pagination
            $(document).on('click', '.lwuc-pagination a[data-page]', this.paginate);
            
            // Enter key in search
            $(document).on('keypress', '#lwuc-search', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    LWUC.filter();
                }
            });
        },

        initFilters: function() {
            // Set default date range (last 30 days)
            var today = new Date();
            var thirtyDaysAgo = new Date(today.getTime() - (30 * 24 * 60 * 60 * 1000));
            
            $('#lwuc-date-from').val(thirtyDaysAgo.toISOString().split('T')[0]);
            $('#lwuc-date-to').val(today.toISOString().split('T')[0]);
        },

        filter: function(e) {
            if (e) e.preventDefault();
            
            this.currentPage = 1;
            this.loadData();
        },

        clearFilters: function(e) {
            if (e) e.preventDefault();
            
            $('#lwuc-search').val('');
            $('#lwuc-source').val('');
            $('#lwuc-blog').val('');
            $('#lwuc-date-from').val('');
            $('#lwuc-date-to').val('');
            
            this.currentPage = 1;
            this.loadData();
        },

        loadData: function() {
            var self = this;
            var $container = $('.lwuc-table-container');
            
            // Show loading state
            $container.addClass('lwuc-loading');
            
            var data = {
                action: this.getActionName(),
                data: {
                    page: this.currentPage || 1,
                    per_page: this.perPage || 20,
                    search: $('#lwuc-search').val(),
                    source: $('#lwuc-source').val(),
                    blog_id: $('#lwuc-blog').val(),
                    date_from: $('#lwuc-date-from').val(),
                    date_to: $('#lwuc-date-to').val()
                }
            };
            
            $.post(ajaxurl, data)
                .done(function(response) {
                    self.displayData(response.rows);
                    self.displayPagination(response.pager);
                })
                .fail(function() {
                    self.showError('Failed to load data. Please try again.');
                })
                .always(function() {
                    $container.removeClass('lwuc-loading');
                });
        },

        getActionName: function() {
            // Check if we're on network admin page
            if ($('body').hasClass('network-admin')) {
                return 'lwuc_network_query';
            }
            return 'lwuc_query';
        },

        displayData: function(rows) {
            var $tbody = $('#lwuc-table tbody');
            $tbody.empty();
            
            if (!rows || rows.length === 0) {
                $tbody.append('<tr><td colspan="' + this.getColumnCount() + '">No data found</td></tr>');
                return;
            }
            
            var self = this;
            $.each(rows, function(index, row) {
                var $tr = $('<tr>');
                
                // Add columns based on context
                if (self.isNetworkPage()) {
                    $tr.append('<td>' + (row.blog_name || '') + '</td>');
                }
                
                $tr.append('<td>' + this.escapeHtml(row.user_login) + '</td>');
                $tr.append('<td>' + this.escapeHtml(row.user_email) + '</td>');
                $tr.append('<td>' + this.escapeHtml(row.user_roles || '') + '</td>');
                $tr.append('<td><span class="lwuc-source lwuc-source-' + row.source + '">' + row.source + '</span></td>');
                $tr.append('<td>' + this.escapeHtml(row.ip_address || '') + '</td>');
                $tr.append('<td>' + this.escapeHtml(row.created_by_user || '') + '</td>');
                $tr.append('<td>' + this.escapeHtml(row.time_since) + '</td>');
                $tr.append('<td><button class="button button-small lwuc-show-backtrace" data-backtrace="' + this.escapeAttr(JSON.stringify(row.backtrace_array || [])) + '">View Backtrace</button></td>');
                
                $tbody.append($tr);
            }.bind(this));
        },

        displayPagination: function(pager) {
            var $pagination = $('.lwuc-pagination');
            $pagination.empty();
            
            if (!pager || pager.total <= pager.per_page) {
                return;
            }
            
            var totalPages = Math.ceil(pager.total / pager.per_page);
            var currentPage = this.currentPage || 1;
            
            var paginationHtml = '<div class="tablenav-pages">';
            paginationHtml += '<span class="displaying-num">' + pager.total + ' items</span>';
            
            if (currentPage > 1) {
                paginationHtml += '<a class="prev-page button" href="#" data-page="' + (currentPage - 1) + '">&laquo;</a>';
            }
            
            paginationHtml += '<span class="paging-input">';
            paginationHtml += '<input class="current-page" type="text" value="' + currentPage + '" size="2" aria-describedby="table-paging">';
            paginationHtml += '<span class="tablenav-paging-text"> of <span class="total-pages">' + totalPages + '</span></span>';
            paginationHtml += '</span>';
            
            if (currentPage < totalPages) {
                paginationHtml += '<a class="next-page button" href="#" data-page="' + (currentPage + 1) + '">&raquo;</a>';
            }
            
            paginationHtml += '</div>';
            
            $pagination.html(paginationHtml);
        },

        paginate: function(e) {
            e.preventDefault();
            this.currentPage = parseInt($(e.target).data('page'));
            this.loadData();
        },

        showBacktrace: function(e) {
            e.preventDefault();
            
            var backtraceData = $(e.target).data('backtrace');
            var backtrace = [];
            
            try {
                if (backtraceData && backtraceData !== '') {
                    backtrace = JSON.parse(backtraceData);
                }
            } catch (error) {
                console.error('Error parsing backtrace:', error);
                backtrace = [];
            }
            
            var content = '';
            
            if (backtrace.length === 0) {
                content = 'No backtrace data available';
            } else {
                $.each(backtrace, function(index, item) {
                    content += '#' + index + ' ';
                    if (item.class) {
                        content += item.class + (item.type || '');
                    }
                    if (item.function) {
                        content += item.function + '()';
                    }
                    if (item.file) {
                        content += ' in ' + item.file;
                    }
                    if (item.line) {
                        content += ':' + item.line;
                    }
                    content += '\n';
                });
            }
            
            $('#lwuc-backtrace-content').text(content);
            $('#lwuc-backtrace-modal').show();
        },

        closeModal: function(e) {
            if (e) e.preventDefault();
            $('#lwuc-backtrace-modal').hide();
        },

        clearLogs: function(e) {
            if (e) e.preventDefault();
            
            var message = this.isNetworkPage() ? 
                'Are you sure you want to clear all network logs?' : 
                'Are you sure you want to clear all logs?';
                
            if (!confirm(message)) {
                return;
            }
            
            var action = this.isNetworkPage() ? 'lwuc_network_clear' : 'lwuc_clear';
            
            $.post(ajaxurl, {action: action})
                .done(function(response) {
                    if (response.success) {
                        this.loadData();
                        this.showSuccess('Logs cleared successfully');
                    } else {
                        this.showError('Failed to clear logs');
                    }
                }.bind(this))
                .fail(function() {
                    this.showError('Failed to clear logs');
                }.bind(this));
        },

        clearBlogLogs: function(e) {
            if (e) e.preventDefault();
            
            var blogId = $('#lwuc-blog').val();
            if (!blogId) {
                this.showError('Please select a blog first');
                return;
            }
            
            if (!confirm('Are you sure you want to clear logs for the selected blog?')) {
                return;
            }
            
            $.post(ajaxurl, {
                action: 'lwuc_network_clear',
                data: {blog_id: blogId}
            })
            .done(function(response) {
                if (response.success) {
                    this.loadData();
                    this.showSuccess('Blog logs cleared successfully');
                } else {
                    this.showError('Failed to clear blog logs');
                }
            }.bind(this))
            .fail(function() {
                this.showError('Failed to clear blog logs');
            }.bind(this));
        },

        showError: function(message) {
            this.showNotice(message, 'error');
        },

        showSuccess: function(message) {
            this.showNotice(message, 'success');
        },

        showNotice: function(message, type) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            // Auto-dismiss after 3 seconds
            setTimeout(function() {
                $notice.fadeOut();
            }, 3000);
        },

        escapeHtml: function(text) {
            if (!text) return '';
            return $('<div>').text(text).html();
        },

        escapeAttr: function(text) {
            if (!text) return '';
            return text.replace(/"/g, '&quot;');
        },

        isNetworkPage: function() {
            return $('body').hasClass('network-admin');
        },

        getColumnCount: function() {
            return this.isNetworkPage() ? 9 : 8;
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        LWUC.init();
    });

})(jQuery);

