( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { useState, useEffect } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, Button, Spinner, Notice } = wp.components;
	const { __ } = wp.i18n;
	const apiFetch = wp.apiFetch;

	registerBlockType( 'aqa/faq', {
		edit: function EditBlock( { attributes, setAttributes } ) {
			const { faqId } = attributes;
			const blockProps = useBlockProps();

			const [ faqs, setFaqs ] = useState( [] );
			const [ loading, setLoading ] = useState( true );
			const [ preview, setPreview ] = useState( null );
			const [ validationResult, setValidationResult ] = useState( null );
			const [ validating, setValidating ] = useState( false );

			// Fetch available FAQs.
			useEffect( function () {
				apiFetch( { path: '/aqa/v1/faqs?per_page=100' } )
					.then( function ( data ) {
						setFaqs( data );
						setLoading( false );
					} )
					.catch( function () {
						setLoading( false );
					} );
			}, [] );

			// Fetch preview when faqId changes.
			useEffect( function () {
				if ( faqId ) {
					apiFetch( { path: '/aqa/v1/faqs/' + faqId } )
						.then( function ( data ) {
							setPreview( data );
						} )
						.catch( function () {
							setPreview( null );
						} );
				} else {
					setPreview( null );
				}
			}, [ faqId ] );

			function handleValidate() {
				if ( ! faqId ) return;
				setValidating( true );
				apiFetch( { path: '/aqa/v1/faqs/' + faqId + '/validate' } )
					.then( function ( result ) {
						setValidationResult( result );
						setValidating( false );
					} )
					.catch( function () {
						setValidating( false );
					} );
			}

			var faqOptions = [
				{ label: __( '— Sélectionner une FAQ —', 'aqa-for-wordpress' ), value: 0 }
			];
			faqs.forEach( function ( faq ) {
				faqOptions.push( { label: faq.title, value: faq.id } );
			} );

			return wp.element.createElement(
				'div',
				blockProps,
				wp.element.createElement(
					InspectorControls,
					null,
					wp.element.createElement(
						PanelBody,
						{ title: __( 'Paramètres AQA', 'aqa-for-wordpress' ) },
						wp.element.createElement( SelectControl, {
							label: __( 'FAQ AQA', 'aqa-for-wordpress' ),
							value: faqId,
							options: faqOptions,
							onChange: function ( val ) {
								setAttributes( { faqId: parseInt( val, 10 ) } );
								setValidationResult( null );
							}
						} ),
						faqId ? wp.element.createElement(
							Button,
							{
								variant: 'secondary',
								onClick: handleValidate,
								disabled: validating,
								style: { marginTop: '8px' }
							},
							validating
								? wp.element.createElement( Spinner, null )
								: __( 'Valider AQA', 'aqa-for-wordpress' )
						) : null,
						validationResult ? wp.element.createElement(
							'div',
							{ style: { marginTop: '12px' } },
							wp.element.createElement(
								'p',
								null,
								wp.element.createElement( 'strong', null, __( 'Score : ', 'aqa-for-wordpress' ) ),
								validationResult.score + '/100'
							),
							wp.element.createElement(
								'p',
								null,
								wp.element.createElement( 'strong', null, __( 'Niveau : ', 'aqa-for-wordpress' ) ),
								validationResult.level ? validationResult.level.charAt( 0 ).toUpperCase() + validationResult.level.slice( 1 ) : __( 'Non conforme', 'aqa-for-wordpress' )
							),
							validationResult.errors && validationResult.errors.length > 0 ? wp.element.createElement(
								Notice,
								{ status: 'warning', isDismissible: false },
								wp.element.createElement(
									'ul',
									null,
									validationResult.errors.map( function ( err, i ) {
										return wp.element.createElement( 'li', { key: i }, err );
									} )
								)
							) : null
						) : null
					)
				),
				loading
					? wp.element.createElement( Spinner, null )
					: ( faqId && preview
						? wp.element.createElement(
							'div',
							{ className: 'aqa-block-preview' },
							wp.element.createElement( 'h3', null, preview.headline || __( 'FAQ AQA', 'aqa-for-wordpress' ) ),
							preview.mainEntity && preview.mainEntity.mainEntity
								? preview.mainEntity.mainEntity.map( function ( q, i ) {
									return wp.element.createElement(
										'div',
										{ key: i, className: 'aqa-block-question-preview' },
										wp.element.createElement( 'h4', null, q.name ),
										wp.element.createElement( 'div', {
											dangerouslySetInnerHTML: { __html: q.acceptedAnswer ? q.acceptedAnswer.text : '' }
										} ),
										wp.element.createElement(
											'small',
											{ style: { color: '#666' } },
											q.dateModified ? __( 'Modifié : ', 'aqa-for-wordpress' ) + q.dateModified : '',
											q.questionVersion ? ' · v' + q.questionVersion : ''
										)
									);
								} )
								: null
						)
						: wp.element.createElement(
							'div',
							{ className: 'aqa-block-placeholder', style: { padding: '40px', textAlign: 'center', background: '#f0f0f0', borderRadius: '4px' } },
							wp.element.createElement( 'span', { className: 'dashicons dashicons-format-chat', style: { fontSize: '48px', width: '48px', height: '48px', color: '#999' } } ),
							wp.element.createElement( 'p', null, __( 'Sélectionnez une FAQ AQA dans le panneau latéral.', 'aqa-for-wordpress' ) )
						)
					)
			);
		},

		save: function () {
			// Dynamic block — rendered server-side.
			return null;
		}
	} );
} )( window.wp );
