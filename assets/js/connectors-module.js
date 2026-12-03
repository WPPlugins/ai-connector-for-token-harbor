/**
 * Token Harbor connector UI for Settings → Connectors.
 *
 * Only @wordpress/connectors is an ESM import. Other WP packages use window.wp.*.
 * API keys are saved through Core Connectors settings (authentication.settingName).
 * This module never hard-codes core credential option names.
 */

import {
	__experimentalRegisterConnector as registerConnector,
	__experimentalConnectorItem as ConnectorItem,
	__experimentalDefaultConnectorSettings as DefaultConnectorSettings,
} from '@wordpress/connectors';

const apiFetch = window.wp.apiFetch;
const { useState, useEffect, useCallback, useMemo, createElement } =
	window.wp.element;
const { __ } = window.wp.i18n;
const {
	Button,
	ComboboxControl,
	Spinner,
	Notice,
	SelectControl,
} = window.wp.components;

const el = createElement;

const CONNECTOR_SLUG = 'token_harbor';
const MODEL_OPTION = 'acth_default_model';
const FALLBACK_OPTION = 'acth_fallback_model';
const PASS_OPTION = 'acth_pass_filter';
const MODELS_PATH = '/ai-connector-for-token-harbor/v1/models';

const MODEL_SETTINGS_FIELDS = [ MODEL_OPTION, FALLBACK_OPTION, PASS_OPTION ].join(
	','
);

const PASS_OPTIONS = [
	{
		label: __( 'All models', 'ai-connector-for-token-harbor' ),
		value: '',
	},
	{
		label: __( 'Agent Pass', 'ai-connector-for-token-harbor' ),
		value: 'Agent Pass',
	},
	{
		label: __( 'Office Pass', 'ai-connector-for-token-harbor' ),
		value: 'Office Pass',
	},
	{
		label: __( 'Frontier Pass', 'ai-connector-for-token-harbor' ),
		value: 'Frontier Pass',
	},
];

function useTokenHarborSettings( authentication ) {
	const settingName =
		( authentication && authentication.settingName ) || '';
	const authConnected = Boolean(
		authentication && authentication.isConnected
	);
	const keySource =
		( authentication && authentication.keySource ) || undefined;

	const [ isLoading, setIsLoading ] = useState( true );
	const [ connectedOverride, setConnectedOverride ] = useState( null );
	const [ model, setModel ] = useState( '' );
	const [ fallbackModel, setFallbackModel ] = useState( '' );
	const [ passFilter, setPassFilter ] = useState( '' );
	const [ models, setModels ] = useState( [] );
	const [ modelsError, setModelsError ] = useState( '' );
	const [ isSavingModel, setIsSavingModel ] = useState( false );
	const [ modelNotice, setModelNotice ] = useState( null );

	const isConnected =
		null !== connectedOverride ? connectedOverride : authConnected;

	const loadSettings = useCallback( async () => {
		try {
			const data = await apiFetch( {
				path: `/wp/v2/settings?_fields=${ MODEL_SETTINGS_FIELDS }`,
			} );
			setModel( data[ MODEL_OPTION ] || '' );
			setFallbackModel( data[ FALLBACK_OPTION ] || '' );
			setPassFilter( data[ PASS_OPTION ] || '' );
		} catch ( error ) {
			// Settings may be unavailable for this user.
		} finally {
			setIsLoading( false );
		}
	}, [] );

	const loadModels = useCallback( async () => {
		setModelsError( '' );
		try {
			const data = await apiFetch( { path: MODELS_PATH } );
			const list = Array.isArray( data?.models ) ? data.models : [];
			setModels( list );
			if ( data?.error ) {
				setModelsError( String( data.error ) );
			}
		} catch ( error ) {
			setModels( [] );
			setModelsError(
				error?.message ||
					__(
						'Could not load models from Token Harbor.',
						'ai-connector-for-token-harbor'
					)
			);
		}
	}, [] );

	useEffect( () => {
		loadSettings();
	}, [ loadSettings ] );

	useEffect( () => {
		if ( isConnected ) {
			loadModels();
		}
	}, [ isConnected, loadModels ] );

	const saveApiKey = useCallback(
		async ( newKey ) => {
			if ( ! settingName ) {
				throw new Error(
					__(
						'Connector setting is unavailable.',
						'ai-connector-for-token-harbor'
					)
				);
			}
			const result = await apiFetch( {
				path: `/wp/v2/settings?_fields=${ settingName }`,
				method: 'POST',
				data: { [ settingName ]: newKey },
			} );
			const returned = result[ settingName ] || '';
			if ( newKey !== '' && ! returned ) {
				throw new Error(
					__(
						'Could not save the API key.',
						'ai-connector-for-token-harbor'
					)
				);
			}
			setConnectedOverride( true );
		},
		[ settingName ]
	);

	const removeApiKey = useCallback( async () => {
		if ( ! settingName ) {
			return;
		}
		await apiFetch( {
			path: `/wp/v2/settings?_fields=${ settingName }`,
			method: 'POST',
			data: { [ settingName ]: '' },
		} );
		setConnectedOverride( false );
		setModels( [] );
	}, [ settingName ] );

	const saveModelSettings = useCallback( async () => {
		setIsSavingModel( true );
		setModelNotice( null );
		try {
			const result = await apiFetch( {
				path: `/wp/v2/settings?_fields=${ MODEL_SETTINGS_FIELDS }`,
				method: 'POST',
				data: {
					[ MODEL_OPTION ]: model,
					[ FALLBACK_OPTION ]: fallbackModel,
					[ PASS_OPTION ]: passFilter,
				},
			} );
			setModel( result[ MODEL_OPTION ] || model );
			setFallbackModel( result[ FALLBACK_OPTION ] || '' );
			setPassFilter( result[ PASS_OPTION ] || '' );
			setModelNotice( {
				status: 'success',
				message: __(
					'Model settings saved.',
					'ai-connector-for-token-harbor'
				),
			} );
			await loadModels();
		} catch ( error ) {
			setModelNotice( {
				status: 'error',
				message:
					error?.message ||
					__(
						'Could not save model settings.',
						'ai-connector-for-token-harbor'
					),
			} );
		} finally {
			setIsSavingModel( false );
		}
	}, [ model, fallbackModel, passFilter, loadModels ] );

	return {
		isLoading,
		isConnected,
		keySource,
		model,
		setModel,
		fallbackModel,
		setFallbackModel,
		passFilter,
		setPassFilter,
		models,
		modelsError,
		isSavingModel,
		modelNotice,
		setModelNotice,
		saveApiKey,
		removeApiKey,
		saveModelSettings,
		loadModels,
	};
}

function filterModelsByPass( models, passFilter ) {
	if ( ! passFilter ) {
		return models;
	}

	return models.filter( ( item ) => {
		const id = typeof item === 'string' ? item : item?.id;
		if ( ! id ) {
			return false;
		}
		if ( /:free$/i.test( id ) ) {
			return true;
		}
		const covered =
			typeof item === 'object' && item ? item.covered_by_plans : null;
		return Array.isArray( covered ) && covered.includes( passFilter );
	} );
}

function toModelOptions( models, currentValue ) {
	const ids = models
		.map( ( item ) => ( typeof item === 'string' ? item : item?.id ) )
		.filter( Boolean );
	const options = ids.map( ( id ) => ( { label: id, value: id } ) );
	if ( currentValue && ! ids.includes( currentValue ) ) {
		options.unshift( { label: currentValue, value: currentValue } );
	}
	return options;
}

function TokenHarborConnector( { name, description, logo, authentication } ) {
	const {
		isLoading,
		isConnected,
		keySource,
		model,
		setModel,
		fallbackModel,
		setFallbackModel,
		passFilter,
		setPassFilter,
		models,
		modelsError,
		isSavingModel,
		modelNotice,
		setModelNotice,
		saveApiKey,
		removeApiKey,
		saveModelSettings,
		loadModels,
	} = useTokenHarborSettings( authentication );

	const [ isExpanded, setIsExpanded ] = useState( false );
	const helpUrl =
		authentication?.credentialsUrl ||
		'https://tokenharbor.ai/dashboard/api-keys';

	const filteredModels = useMemo(
		() => filterModelsByPass( models, passFilter ),
		[ models, passFilter ]
	);
	const modelOptions = useMemo(
		() => toModelOptions( filteredModels, model ),
		[ filteredModels, model ]
	);
	const fallbackOptions = useMemo( () => {
		const options = toModelOptions( filteredModels, fallbackModel );
		return [
			{
				label: __( 'None', 'ai-connector-for-token-harbor' ),
				value: '',
			},
			...options.filter( ( option ) => option.value !== model ),
		];
	}, [ filteredModels, fallbackModel, model ] );

	if ( isLoading ) {
		return el( ConnectorItem, {
			logo,
			name,
			description,
			actionArea: el( Spinner ),
		} );
	}

	const buttonLabel = isConnected
		? __( 'Edit', 'ai-connector-for-token-harbor' )
		: __( 'Set Up', 'ai-connector-for-token-harbor' );

	const actionButton = el(
		Button,
		{
			variant: isConnected ? 'tertiary' : 'secondary',
			size: isConnected ? undefined : 'compact',
			onClick: () => setIsExpanded( ! isExpanded ),
			'aria-expanded': isExpanded,
		},
		buttonLabel
	);

	const clearNotice = () => setModelNotice( null );

	const settingsPanel =
		isExpanded &&
		el(
			'div',
			{ className: 'acth-connector-settings' },
			el(
				'div',
				{ className: 'acth-connector-settings__section' },
				el( DefaultConnectorSettings, {
					key: isConnected ? 'connected' : 'disconnected',
					onSave: async ( value ) => {
						await saveApiKey( value );
					},
					onRemove: removeApiKey,
					initialValue: isConnected ? '••••••••••••••••' : '',
					readOnly: isConnected,
					keySource,
					helpUrl,
					helpLabel: __(
						'Get API key',
						'ai-connector-for-token-harbor'
					),
				} )
			),
			isConnected &&
				el(
					'div',
					{
						className:
							'acth-connector-settings__section acth-connector-settings__section--model',
					},
					el(
						'div',
						{ className: 'acth-connector-settings__intro' },
						el(
							'h3',
							{ className: 'acth-connector-settings__title' },
							__(
								'Model preferences',
								'ai-connector-for-token-harbor'
							)
						),
						el(
							'p',
							{ className: 'acth-connector-settings__help' },
							__(
								'WordPress AI will try your default model, then the fallback. Free (:free) models can be chosen directly from the list.',
								'ai-connector-for-token-harbor'
							)
						)
					),
					modelsError &&
						el(
							Notice,
							{
								status: 'warning',
								isDismissible: false,
								className: 'acth-connector-settings__notice',
							},
							modelsError
						),
					el(
						'div',
						{ className: 'acth-connector-settings__field' },
						el( SelectControl, {
							label: __(
								'Pass filter',
								'ai-connector-for-token-harbor'
							),
							help: __(
								'Only list models covered by this Pass (free routes still appear). Avoids models that return payment required on lower Passes.',
								'ai-connector-for-token-harbor'
							),
							value: passFilter,
							options: PASS_OPTIONS,
							onChange: ( value ) => {
								setPassFilter( value || '' );
								clearNotice();
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					),
					el(
						'div',
						{ className: 'acth-connector-settings__field' },
						el( ComboboxControl, {
							label: __(
								'Default model',
								'ai-connector-for-token-harbor'
							),
							value: model,
							options: modelOptions,
							onChange: ( value ) => {
								setModel( value || '' );
								clearNotice();
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					),
					el(
						'div',
						{ className: 'acth-connector-settings__field' },
						el( ComboboxControl, {
							label: __(
								'Fallback model',
								'ai-connector-for-token-harbor'
							),
							help: __(
								'Used if the default fails (rate limit, unavailable, or payment required).',
								'ai-connector-for-token-harbor'
							),
							value: fallbackModel,
							options: fallbackOptions,
							onChange: ( value ) => {
								setFallbackModel( value || '' );
								clearNotice();
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					),
					el(
						'div',
						{ className: 'acth-connector-settings__actions' },
						el(
							Button,
							{
								variant: 'primary',
								__next40pxDefaultSize: true,
								isBusy: isSavingModel,
								disabled: ! model || isSavingModel,
								onClick: saveModelSettings,
							},
							__(
								'Save model settings',
								'ai-connector-for-token-harbor'
							)
						),
						el(
							Button,
							{
								variant: 'secondary',
								__next40pxDefaultSize: true,
								onClick: loadModels,
							},
							__(
								'Refresh models',
								'ai-connector-for-token-harbor'
							)
						)
					),
					modelNotice &&
						el(
							Notice,
							{
								status: modelNotice.status,
								isDismissible: true,
								className: 'acth-connector-settings__notice',
								onRemove: () => setModelNotice( null ),
							},
							modelNotice.message
						)
				)
		);

	return el(
		ConnectorItem,
		{
			logo,
			name,
			description,
			actionArea: actionButton,
		},
		settingsPanel
	);
}

function registerTokenHarborConnector() {
	registerConnector( CONNECTOR_SLUG, {
		render: TokenHarborConnector,
	} );
}

registerTokenHarborConnector();
queueMicrotask( registerTokenHarborConnector );
setTimeout( registerTokenHarborConnector, 0 );
