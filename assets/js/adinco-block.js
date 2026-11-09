(function(blocks, element, blockEditor, components) {
    var el = element.createElement;
    var InspectorControls = blockEditor.InspectorControls;
    var PanelBody = components.PanelBody;
    var RangeControl = components.RangeControl;
    var SelectControl = components.SelectControl;
    var ToggleControl = components.ToggleControl;

    blocks.registerBlockType('adinco/propiedades-grid', {
        title: 'Grilla de Propiedades Adinco',
        icon: 'building',
        category: 'widgets',
        attributes: {
            cantidad:   { type: 'number', default: 6 },
            columnas:   { type: 'number', default: 3 },
            operacion:  { type: 'string', default: '' },
            tipo:       { type: 'string', default: '' },
            moneda:     { type: 'string', default: '' },
            orden:      { type: 'string', default: 'date_desc' },
            paginacion: { type: 'boolean', default: false }
        },
        edit: function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;

            var operacionOptions = [
                { label: 'Todas las operaciones', value: '' },
                { label: 'Venta', value: 'Venta' },
                { label: 'Alquiler', value: 'Alquiler' }
            ];

            var tipoOptions = [
                { label: 'Todos los tipos', value: '' },
                { label: 'Casa', value: 'Casa' },
                { label: 'Departamento', value: 'Departamento' },
                { label: 'PH', value: 'PH' },
                { label: 'Terreno', value: 'Terreno' },
                { label: 'Local Comercial', value: 'Local Comercial' },
                { label: 'Oficina', value: 'Oficina' }
            ];

            var monedaOptions = [
                { label: 'Todas las monedas', value: '' },
                { label: 'Solo Pesos (ARS)', value: 'ARS' },
                { label: 'Solo Dólares (USD)', value: 'USD' }
            ];

            var ordenOptions = [
                { label: 'Más recientes primero', value: 'date_desc' },
                { label: 'Precio: Menor a Mayor', value: 'price_asc' },
                { label: 'Precio: Mayor a Menor', value: 'price_desc' },
                { label: 'Nombre: A - Z', value: 'title_asc' }
            ];

            return el('div', { className: 'adinco-block-editor-wrapper' },
                el(InspectorControls, {},
                    el(PanelBody, { title: 'Filtros Generales', initialOpen: true },
                        el(SelectControl, {
                            label: 'Operación',
                            value: attributes.operacion,
                            options: operacionOptions,
                            onChange: function(value) { setAttributes({ operacion: value }); }
                        }),
                        el(SelectControl, {
                            label: 'Tipo de Propiedad',
                            value: attributes.tipo,
                            options: tipoOptions,
                            onChange: function(value) { setAttributes({ tipo: value }); }
                        }),
                        el(SelectControl, {
                            label: 'Moneda',
                            value: attributes.moneda,
                            options: monedaOptions,
                            onChange: function(value) { setAttributes({ moneda: value }); }
                        })
                    ),
                    el(PanelBody, { title: 'Diseño y Paginación', initialOpen: true },
                        el(RangeControl, {
                            label: attributes.paginacion ? 'Propiedades por página' : 'Cantidad a mostrar',
                            value: attributes.cantidad,
                            onChange: function(value) { setAttributes({ cantidad: value }); },
                            min: 1,
                            max: 24
                        }),
                        el(RangeControl, {
                            label: 'Columnas',
                            value: attributes.columnas,
                            onChange: function(value) { setAttributes({ columnas: value }); },
                            min: 1,
                            max: 4
                        }),
                        el(SelectControl, {
                            label: 'Ordenar por',
                            value: attributes.orden,
                            options: ordenOptions,
                            onChange: function(value) { setAttributes({ orden: value }); }
                        }),
                        el(ToggleControl, {
                            label: 'Habilitar Paginación',
                            help: attributes.paginacion ? 'Muestra botones para navegar entre páginas' : 'Muestra una lista fija de propiedades',
                            checked: attributes.paginacion,
                            onChange: function(value) { setAttributes({ paginacion: value }); }
                        })
                    )
                ),
                el('div', { style: { padding: '20px', background: '#f0f0f1', border: '1px dashed #c3c4c7', textAlign: 'center' } },
                    el('strong', {}, 'Grilla de Propiedades Adinco'),
                    el('p', {}, 
                        'Op: ' + (attributes.operacion || 'Todas') + 
                        ' | Tipo: ' + (attributes.tipo || 'Todos') + 
                        ' | Moneda: ' + (attributes.moneda || 'Todas') + 
                        ' | ' + attributes.cantidad + ' props (' + attributes.columnas + ' cols)' +
                        (attributes.paginacion ? ' [Paginado]' : '')
                    )
                )
            );
        },
        save: function() {
            return null;
        }
    });

    blocks.registerBlockType('adinco/filtro-busqueda', {
        title: 'Buscador de Propiedades Adinco',
        icon: 'search',
        category: 'widgets',
        attributes: {},
        edit: function() {
            return el('div', { style: { padding: '20px', background: '#f0f0f1', border: '1px dashed #c3c4c7', textAlign: 'center' } },
                el('strong', {}, 'Buscador de Propiedades Adinco'),
                el('p', {}, 'Muestra el formulario de búsqueda. Al enviarlo redirige a los resultados del catálogo.')
            );
        },
        save: function() {
            return null;
        }
    });
})(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor,
    window.wp.components
);