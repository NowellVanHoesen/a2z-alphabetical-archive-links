/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * React hook that is used to mark the block wrapper element.
 * It provides all the necessary props like the class name.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-block-editor/#useblockprops
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-edit-save/#edit
 *
 * @return {Element} Element to render.
 */
export default function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps({ className: 'a2zaal_widget' });
	const { title, showCounts, selectedPostType } = attributes;
	// Added by the plugin with wp_add_inline_script() in the block editor.
	const availablePostTypes = window.NVWDA2ZAAL_activePostTypes || [];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'nvwd-a2zaal' ) }>
					<TextControl
						label={ __( 'Title', 'nvwd-a2zaal' ) }
						value={ title || '' }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
					/>
					{ availablePostTypes.length > 0
						? <SelectControl
							label={ __( 'Post Type', 'nvwd-a2zaal' ) }
							value={ selectedPostType }
							onChange={ ( value ) =>
								setAttributes( 	{ selectedPostType: value } )
							}>
								{ availablePostTypes.map( ( postType ) => (
									<option key={ postType } value={ postType }>{ postType }</option>
								) ) }
						</SelectControl>
						: <p>{ __( 'There are no active Post Types. Please select a post type in the plugin settings.', 'nvwd-a2zaal' ) }</p>
					}
					<ToggleControl
						checked={ !! showCounts }
						label={ __( 'Show Counts', 'nvwd-a2zaal' ) }
						onChange={ () =>
							setAttributes( { showCounts: ! showCounts } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				{ title && (
					<h2 className="widget-title">{ title }</h2>
				) }
				{ showCounts && sprintf(
					/* translators: %s: post type name */
					__( 'A2z Links placeholder for %s - with Show Counts enabled', 'nvwd-a2zaal' ),
					selectedPostType
				) }
				{ ! showCounts && sprintf(
					/* translators: %s: post type name */
					__( 'A2z Links placeholder for %s - with Show Counts disabled', 'nvwd-a2zaal' ),
					selectedPostType
				) }
			</section>
		</>
	);
}
