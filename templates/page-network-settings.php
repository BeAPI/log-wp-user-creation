<?php
/**
 * Network settings page template for Log WP User Creation plugin
 *
 * @package Log_WP_User_Creation
 * @since 1.0.0
 */

defined( 'ABSPATH' ) or exit;

$sources = LWUC()->query->get_network_sources();
$blogs = LWUC()->query->get_network_blogs();
$nonce = wp_create_nonce( 'lwuc_network_nonce' );
?>

<div class="wrap">
    <h1><?php esc_html_e( 'Log WP User Creation - Network', 'log-wp-user-creation' ); ?></h1>
    
    <div class="lwuc-filters">
        <div class="lwuc-filter-row">
            <div class="lwuc-filter-item">
                <label for="lwuc-search"><?php esc_html_e( 'Search:', 'log-wp-user-creation' ); ?></label>
                <input type="text" id="lwuc-search" placeholder="<?php esc_attr_e( 'User login, email, or IP...', 'log-wp-user-creation' ); ?>">
            </div>
            
            <div class="lwuc-filter-item">
                <label for="lwuc-blog"><?php esc_html_e( 'Blog:', 'log-wp-user-creation' ); ?></label>
                <select id="lwuc-blog">
                    <option value=""><?php esc_html_e( 'All Blogs', 'log-wp-user-creation' ); ?></option>
                    <?php foreach ( $blogs as $blog ) : ?>
                        <option value="<?php echo esc_attr( $blog['id'] ); ?>"><?php echo esc_html( $blog['name'] ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="lwuc-filter-item">
                <label for="lwuc-source"><?php esc_html_e( 'Source:', 'log-wp-user-creation' ); ?></label>
                <select id="lwuc-source">
                    <option value=""><?php esc_html_e( 'All Sources', 'log-wp-user-creation' ); ?></option>
                    <?php foreach ( $sources as $source ) : ?>
                        <option value="<?php echo esc_attr( $source ); ?>"><?php echo esc_html( ucfirst( $source ) ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="lwuc-filter-item">
                <label for="lwuc-date-from"><?php esc_html_e( 'From:', 'log-wp-user-creation' ); ?></label>
                <input type="date" id="lwuc-date-from">
            </div>
            
            <div class="lwuc-filter-item">
                <label for="lwuc-date-to"><?php esc_html_e( 'To:', 'log-wp-user-creation' ); ?></label>
                <input type="date" id="lwuc-date-to">
            </div>
            
            <div class="lwuc-filter-item">
                <button type="button" id="lwuc-filter" class="button button-primary">
                    <?php esc_html_e( 'Filter', 'log-wp-user-creation' ); ?>
                </button>
                <button type="button" id="lwuc-clear" class="button">
                    <?php esc_html_e( 'Clear', 'log-wp-user-creation' ); ?>
                </button>
            </div>
        </div>
    </div>
    
    <div class="lwuc-actions">
        <button type="button" id="lwuc-clear-logs" class="button button-secondary">
            <?php esc_html_e( 'Clear All Logs', 'log-wp-user-creation' ); ?>
        </button>
        <button type="button" id="lwuc-clear-blog-logs" class="button button-secondary">
            <?php esc_html_e( 'Clear Selected Blog Logs', 'log-wp-user-creation' ); ?>
        </button>
    </div>
    
    <div class="lwuc-table-container">
        <table class="wp-list-table widefat fixed striped" id="lwuc-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Blog', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'User', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'Email', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'Roles', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'Source', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'IP Address', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'Created By', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'log-wp-user-creation' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'log-wp-user-creation' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <!-- Data will be loaded via AJAX -->
            </tbody>
        </table>
    </div>
    
    <div class="lwuc-pagination">
        <!-- Pagination will be loaded via AJAX -->
    </div>
</div>

<!-- Modal for user creation details -->
<div id="lwuc-details-modal" class="lwuc-modal" style="display: none;">
    <div class="lwuc-modal-content lwuc-modal-large">
        <div class="lwuc-modal-header">
            <h3><?php esc_html_e( 'User Creation Details', 'log-wp-user-creation' ); ?></h3>
            <span class="lwuc-modal-close">&times;</span>
        </div>
        <div class="lwuc-modal-body">
            <div id="lwuc-details-content"></div>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    var lwuc = {
        currentPage: 1,
        perPage: 20,
        
        init: function() {
            this.bindEvents();
            this.loadData();
        },
        
        bindEvents: function() {
            $('#lwuc-filter').on('click', this.filter);
            $('#lwuc-clear').on('click', this.clearFilters);
            $('#lwuc-clear-logs').on('click', this.clearLogs);
            $('#lwuc-clear-blog-logs').on('click', this.clearBlogLogs);
            $('.lwuc-modal-close').on('click', this.closeModal);
            $(document).on('click', '.lwuc-show-details', this.showDetails);
        },
        
        filter: function() {
            lwuc.currentPage = 1;
            lwuc.loadData();
        },
        
        clearFilters: function() {
            $('#lwuc-search').val('');
            $('#lwuc-blog').val('');
            $('#lwuc-source').val('');
            $('#lwuc-date-from').val('');
            $('#lwuc-date-to').val('');
            lwuc.currentPage = 1;
            lwuc.loadData();
        },
        
        loadData: function() {
            var data = {
                action: 'lwuc_network_query',
                _wpnonce: '<?php echo $nonce; ?>',
                data: {
                    page: lwuc.currentPage,
                    per_page: lwuc.perPage,
                    search: $('#lwuc-search').val(),
                    blog_id: $('#lwuc-blog').val(),
                    source: $('#lwuc-source').val(),
                    date_from: $('#lwuc-date-from').val(),
                    date_to: $('#lwuc-date-to').val()
                }
            };
            
            $.post(ajaxurl, data, function(response) {
                lwuc.displayData(response.rows);
                lwuc.displayPagination(response.pager);
            });
        },
        
        displayData: function(rows) {
            var tbody = $('#lwuc-table tbody');
            tbody.empty();
            
            if (rows.length === 0) {
                tbody.append('<tr><td colspan="9"><?php esc_html_e( 'No data found', 'log-wp-user-creation' ); ?></td></tr>');
                return;
            }
            
            $.each(rows, function(index, row) {
                var tr = $('<tr>');
                tr.append('<td>' + (row.blog_name || '') + '</td>');
                tr.append('<td>' + row.user_login + '</td>');
                tr.append('<td>' + row.user_email + '</td>');
                tr.append('<td>' + (row.user_roles || '') + '</td>');
                tr.append('<td><span class="lwuc-source lwuc-source-' + row.source + '">' + row.source + '</span></td>');
                tr.append('<td>' + (row.ip_address || '') + '</td>');
                tr.append('<td>' + (row.created_by_user || '') + '</td>');
                tr.append('<td>' + row.time_since + '</td>');
                tr.append('<td><button class="button button-small lwuc-show-details" data-row="' + encodeURIComponent(JSON.stringify(row)) + '"><?php esc_html_e( 'View Details', 'log-wp-user-creation' ); ?></button></td>');
                tbody.append(tr);
            });
        },
        
        displayPagination: function(pager) {
            var pagination = $('.lwuc-pagination');
            pagination.empty();
            
            if (pager.total <= pager.per_page) {
                return;
            }
            
            var totalPages = Math.ceil(pager.total / pager.per_page);
            var currentPage = lwuc.currentPage;
            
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
            
            pagination.html(paginationHtml);
            
            // Bind pagination events
            pagination.find('a[data-page]').on('click', function(e) {
                e.preventDefault();
                lwuc.currentPage = parseInt($(this).data('page'));
                lwuc.loadData();
            });
        },
        
        showDetails: function(e) {
            e.preventDefault();
            
            var rowData = JSON.parse(decodeURIComponent($(e.target).data('row')));
            var content = '';
            
            // User Information
            content += '<div class="lwuc-detail-section">';
            content += '<h4>User Information</h4>';
            content += '<table class="lwuc-detail-table">';
            content += '<tr><td><strong>User ID:</strong></td><td>' + (rowData.user_id || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>User Login:</strong></td><td>' + (rowData.user_login || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>User Email:</strong></td><td>' + (rowData.user_email || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>User Roles:</strong></td><td>' + (rowData.user_roles || 'N/A') + '</td></tr>';
            content += '</table>';
            content += '</div>';
            
            // Creation Information
            content += '<div class="lwuc-detail-section">';
            content += '<h4>Creation Information</h4>';
            content += '<table class="lwuc-detail-table">';
            content += '<tr><td><strong>Created By User ID:</strong></td><td>' + (rowData.created_by_user_id || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>Created By User:</strong></td><td>' + (rowData.created_by_user || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>Date Added:</strong></td><td>' + (rowData.date_added || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>Time Since:</strong></td><td>' + (rowData.time_since || 'N/A') + '</td></tr>';
            content += '</table>';
            content += '</div>';
            
            // Request Information
            content += '<div class="lwuc-detail-section">';
            content += '<h4>Request Information</h4>';
            content += '<table class="lwuc-detail-table">';
            content += '<tr><td><strong>Source:</strong></td><td><span class="lwuc-source lwuc-source-' + (rowData.source || 'unknown') + '">' + (rowData.source || 'N/A') + '</span></td></tr>';
            content += '<tr><td><strong>IP Address:</strong></td><td>' + (rowData.ip_address || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>User Agent:</strong></td><td>' + (rowData.user_agent || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>Request URI:</strong></td><td>' + (rowData.request_uri || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>Referer:</strong></td><td>' + (rowData.referer || 'N/A') + '</td></tr>';
            content += '<tr><td><strong>Cookies:</strong></td><td>' + (rowData.cookies || 'N/A') + '</td></tr>';
            content += '</table>';
            content += '</div>';
            
            // Context Flags
            content += '<div class="lwuc-detail-section">';
            content += '<h4>Context Flags</h4>';
            content += '<table class="lwuc-detail-table">';
            content += '<tr><td><strong>Is AJAX:</strong></td><td>' + (rowData.is_ajax ? 'Yes' : 'No') + '</td></tr>';
            content += '<tr><td><strong>Is REST:</strong></td><td>' + (rowData.is_rest ? 'Yes' : 'No') + '</td></tr>';
            content += '<tr><td><strong>Is CLI:</strong></td><td>' + (rowData.is_cli ? 'Yes' : 'No') + '</td></tr>';
            content += '<tr><td><strong>Is Admin:</strong></td><td>' + (rowData.is_admin ? 'Yes' : 'No') + '</td></tr>';
            content += '<tr><td><strong>Is Frontend:</strong></td><td>' + (rowData.is_frontend ? 'Yes' : 'No') + '</td></tr>';
            content += '</table>';
            content += '</div>';
            
            // Backtrace Information
            if (rowData.backtrace_array && rowData.backtrace_array.length > 0) {
                content += '<div class="lwuc-detail-section">';
                content += '<h4>Backtrace</h4>';
                content += '<div class="lwuc-backtrace-content">';
                $.each(rowData.backtrace_array, function(index, item) {
                    content += '<div class="lwuc-backtrace-item">';
                    content += '<strong>#' + index + '</strong> ';
                    if (item.class) {
                        content += item.class + (item.type || '');
                    }
                    if (item.function) {
                        content += item.function + '()';
                    }
                    if (item.file) {
                        content += '<br><small>in ' + item.file;
                        if (item.line) {
                            content += ':' + item.line;
                        }
                        content += '</small>';
                    }
                    content += '</div>';
                });
                content += '</div>';
                content += '</div>';
            }
            
            $('#lwuc-details-content').html(content);
            $('#lwuc-details-modal').show();
        },
        
        closeModal: function() {
            $('#lwuc-details-modal').hide();
        },
        
        clearLogs: function() {
            if (confirm('<?php esc_js( __( 'Are you sure you want to clear all network logs?', 'log-wp-user-creation' ) ); ?>')) {
                $.post(ajaxurl, {
                    action: 'lwuc_network_clear',
                    _wpnonce: '<?php echo $nonce; ?>'
                }, function(response) {
                    if (response.success) {
                        lwuc.loadData();
                        alert('<?php esc_js( __( 'Network logs cleared successfully', 'log-wp-user-creation' ) ); ?>');
                    }
                });
            }
        },
        
        clearBlogLogs: function() {
            var blogId = $('#lwuc-blog').val();
            if (!blogId) {
                alert('<?php esc_js( __( 'Please select a blog first', 'log-wp-user-creation' ) ); ?>');
                return;
            }
            
            if (confirm('<?php esc_js( __( 'Are you sure you want to clear logs for the selected blog?', 'log-wp-user-creation' ) ); ?>')) {
                $.post(ajaxurl, {
                    action: 'lwuc_network_clear',
                    _wpnonce: '<?php echo $nonce; ?>',
                    data: {blog_id: blogId}
                }, function(response) {
                    if (response.success) {
                        lwuc.loadData();
                        alert('<?php esc_js( __( 'Blog logs cleared successfully', 'log-wp-user-creation' ) ); ?>');
                    }
                });
            }
        }
    };
    
    lwuc.init();
    lwuc.loadData(); // Load data on page load
});
</script>

