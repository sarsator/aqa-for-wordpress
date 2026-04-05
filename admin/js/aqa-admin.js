/**
 * AQA for WordPress — Admin JavaScript.
 *
 * Handles repeater add/remove, sortable, collapse/expand, and AJAX validation.
 */
( function ( $ ) {
	'use strict';

	var questionIndex = $( '.aqa-question-row' ).length;

	// Initialize sortable on questions.
	function initSortable() {
		$( '#aqa-questions-repeater' ).sortable( {
			handle: '.aqa-drag-handle',
			placeholder: 'aqa-sortable-placeholder',
			update: function () {
				renumberQuestions();
			}
		} );
	}

	// Renumber question labels.
	function renumberQuestions() {
		$( '#aqa-questions-repeater .aqa-question-row' ).each( function ( i ) {
			$( this ).find( '.aqa-question-number' ).text( 'Q' + ( i + 1 ) );
		} );
	}

	// Add question.
	$( document ).on( 'click', '.aqa-add-question', function () {
		var template = $( '#aqa-question-template' ).html();
		template = template.replace( /__INDEX__/g, questionIndex );
		$( '#aqa-questions-repeater' ).append( template );
		questionIndex++;
		renumberQuestions();
	} );

	// Remove question.
	$( document ).on( 'click', '.aqa-remove-question', function ( e ) {
		e.stopPropagation();
		if ( confirm( aqaAdmin.i18n.confirmDelete ) ) {
			$( this ).closest( '.aqa-question-row' ).slideUp( 200, function () {
				$( this ).remove();
				renumberQuestions();
			} );
		}
	} );

	// Toggle question collapse.
	$( document ).on( 'click', '.aqa-question-header', function ( e ) {
		if ( $( e.target ).closest( '.aqa-remove-question' ).length ) return;
		$( this ).closest( '.aqa-question-row' ).toggleClass( 'collapsed' );
	} );

	// Add citation.
	$( document ).on( 'click', '.aqa-add-citation', function () {
		var qIndex = $( this ).data( 'question-index' );
		var template = $( '#aqa-citation-template' ).html();
		var cIndex = $( this ).siblings( '.aqa-citations-list' ).children().length;
		template = template.replace( /__QINDEX__/g, qIndex );
		template = template.replace( /__CINDEX__/g, cIndex );
		$( this ).siblings( '.aqa-citations-list' ).append( template );
	} );

	// Add changelog entry.
	$( document ).on( 'click', '.aqa-add-changelog', function () {
		var qIndex = $( this ).data( 'question-index' );
		var template = $( '#aqa-changelog-template' ).html();
		var clIndex = $( this ).siblings( '.aqa-changelog-list' ).children().length;
		template = template.replace( /__QINDEX__/g, qIndex );
		template = template.replace( /__CLINDEX__/g, clIndex );
		$( this ).siblings( '.aqa-changelog-list' ).append( template );
	} );

	// Add monitoring source.
	$( document ).on( 'click', '.aqa-add-monitoring-source', function () {
		var template = $( '#aqa-monitoring-template' ).html();
		var mIndex = $( '.aqa-monitoring-repeater' ).children().length;
		template = template.replace( /__MINDEX__/g, mIndex );
		$( '.aqa-monitoring-repeater' ).append( template );
	} );

	// Add default monitoring source (settings page).
	$( document ).on( 'click', '.aqa-add-default-monitoring', function () {
		var container = $( '#aqa-default-monitoring' );
		var index = container.children().length;
		var html = '<div class="aqa-monitoring-row aqa-sub-row">' +
			'<div class="aqa-field-row">' +
			'<div class="aqa-field-group aqa-field-third">' +
			'<label>' + aqaAdmin.i18n.addSource.replace( 'Ajouter une source', 'Nom' ) + '</label>' +
			'<input type="text" name="aqa_default_monitoring_sources[' + index + '][name]" class="widefat" />' +
			'</div>' +
			'<div class="aqa-field-group aqa-field-third">' +
			'<label>URL</label>' +
			'<input type="url" name="aqa_default_monitoring_sources[' + index + '][url]" class="widefat" />' +
			'</div>' +
			'<div class="aqa-field-group aqa-field-third">' +
			'<label>Type</label>' +
			'<select name="aqa_default_monitoring_sources[' + index + '][source_type]" class="widefat">' +
			'<option value="official">Officielle</option>' +
			'<option value="legal">Légale</option>' +
			'<option value="professional">Professionnelle</option>' +
			'<option value="academic">Académique</option>' +
			'<option value="media">Média</option>' +
			'</select>' +
			'<button type="button" class="button-link aqa-remove-sub-row"><span class="dashicons dashicons-dismiss"></span></button>' +
			'</div></div></div>';
		container.append( html );
	} );

	// Remove sub-row (citation, changelog, monitoring).
	$( document ).on( 'click', '.aqa-remove-sub-row', function ( e ) {
		e.preventDefault();
		$( this ).closest( '.aqa-sub-row' ).slideUp( 150, function () {
			$( this ).remove();
		} );
	} );

	// AJAX validation.
	$( document ).on( 'click', '.aqa-validate-btn', function () {
		var $btn = $( this );
		var postId = $( '#post_ID' ).val();

		if ( ! postId ) return;

		$btn.prop( 'disabled', true ).text( aqaAdmin.i18n.validating );

		$.post( aqaAdmin.ajaxUrl, {
			action: 'aqa_validate',
			nonce: aqaAdmin.nonce,
			post_id: postId
		}, function ( response ) {
			if ( response.success ) {
				var data = response.data;
				var colors = { basic: '#3182CE', standard: '#D69E2E', full: '#38A169' };
				var color = colors[ data.level ] || '#999';

				var html = '<div class="aqa-validation-result">';
				html += '<div class="aqa-score-display" style="text-align:center;margin:10px 0;">';
				html += '<span style="font-size:36px;font-weight:700;color:' + color + '">' + data.score + '</span>';
				html += '<span style="font-size:18px;color:#666">/100</span></div>';
				html += '<p style="text-align:center;">Niveau : <strong>' + ( data.level ? data.level.charAt( 0 ).toUpperCase() + data.level.slice( 1 ) : 'Non conforme' ) + '</strong></p>';

				if ( data.errors && data.errors.length > 0 ) {
					html += '<ul class="aqa-validation-errors">';
					data.errors.forEach( function ( err ) {
						html += '<li>' + err + '</li>';
					} );
					html += '</ul>';
				}
				html += '</div>';

				$btn.closest( '#aqa-validation' ).find( '.inside' ).children( '.aqa-validation-result, p.description' ).remove();
				$btn.before( html );
			}

			$btn.prop( 'disabled', false ).text( 'Valider maintenant' );
		} );
	} );

	// Update question title preview on input.
	$( document ).on( 'input', '.aqa-question-name', function () {
		var text = $( this ).val().substring( 0, 60 );
		$( this ).closest( '.aqa-question-row' ).find( '.aqa-question-title-preview' ).text( text );
	} );

	// Init.
	$( document ).ready( function () {
		initSortable();
	} );
} )( jQuery );
