/**
 * Admin JavaScript for WordFence IP Whitelist Sync
 *
 * @package WF_IP_Whitelist_Sync
 */

(function($) {
	'use strict';

	$(document).ready(function() {

		/**
		 * Manual Sync Step 1 - Select All functionality
		 */
		$('#wfipws-select-all-top, #wfipws-select-all-bottom').on('change', function() {
			var isChecked = $(this).is(':checked');
			$('.wfipws-source-checkbox').prop('checked', isChecked);

			// Sync both select-all checkboxes
			$('#wfipws-select-all-top, #wfipws-select-all-bottom').prop('checked', isChecked);
		});

		/**
		 * Manual Sync Step 1 - Update select-all checkboxes when individual items change
		 */
		$('.wfipws-source-checkbox').on('change', function() {
			var totalCheckboxes = $('.wfipws-source-checkbox').length;
			var checkedCheckboxes = $('.wfipws-source-checkbox:checked').length;
			var allChecked = totalCheckboxes === checkedCheckboxes;

			$('#wfipws-select-all-top, #wfipws-select-all-bottom').prop('checked', allChecked);
		});

		/**
		 * Manual Sync Step 1 - Validate form submission
		 */
		$('#wfipws-manual-sync-form').on('submit', function(e) {
			var checkedCount = $('.wfipws-source-checkbox:checked').length;

			if (checkedCount === 0) {
				e.preventDefault();
				alert('Please select at least one sync source to continue.');
				return false;
			}
		});

		/**
		 * Manual Sync Step 2 - Count IPs in textareas
		 */
		function countIPs(textarea) {
			var content = $(textarea).val().trim();
			if (content === '') {
				return 0;
			}
			var lines = content.split('\n').filter(function(line) {
				return line.trim() !== '';
			});
			return lines.length;
		}

		/**
		 * Manual Sync Step 2 - Update IP counts when textarea changes
		 */
		$('.wfipws-ip-textarea').on('input', function() {
			var count = countIPs(this);
			var countLabel = $(this).siblings('.ip-count');
			if (countLabel.length) {
				countLabel.text(count + ' IPs');
			}
		});

		/**
		 * Manual Sync Step 2 - Validate form submission
		 */
		$('#wfipws-apply-changes-form').on('submit', function(e) {
			var checkedCount = $('.wfipws-apply-checkbox:checked').length;

			if (checkedCount === 0) {
				e.preventDefault();
				alert('Please select at least one source to apply changes.');
				return false;
			}

			// Confirm before applying
			var confirmed = confirm('Are you sure you want to apply these changes to the WordFence whitelist?');
			if (!confirmed) {
				e.preventDefault();
				return false;
			}
		});

		/**
		 * Sync Sources page - Confirm delete
		 */
		$('.button-link-delete').on('click', function(e) {
			var confirmed = confirm('Are you sure you want to delete this sync source?');
			if (!confirmed) {
				e.preventDefault();
				return false;
			}
		});

		/**
		 * Edit Source - Show/hide fields based on format selection
		 */
		$('#format').on('change', function() {
			var format = $(this).val();
			// Could add format-specific field visibility here if needed
		});

		/**
		 * Auto-dismiss admin notices after 5 seconds
		 */
		setTimeout(function() {
			$('.notice.is-dismissible').fadeOut('slow', function() {
				$(this).remove();
			});
		}, 5000);

	});

})(jQuery);
