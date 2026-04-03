( function ( blocks, element, i18n, serverSideRender ) {
    var el = element.createElement;

    blocks.registerBlockType( 'gcalendar/events-list', {
        title: i18n.__('GCalendar Events List', 'gcalendar'),
        icon: 'calendar-alt',
        category: 'widgets',
        attributes: {
            numberposts: {
                type: 'number',
                default: 10,
            },
            category: {
                type: 'string',
                default: '',
            },
        },
        edit: function ( props ) {
            var attributes = props.attributes;

            return el(
                'div',
                { className: props.className },
                el('p', {}, i18n.__('GCalendar Events List placeholder', 'gcalendar')),
                el(serverSideRender, {
                    block: 'gcalendar/events-list',
                    attributes: attributes,
                })
            );
        },
        save: function () {
            return null;
        },
    } );
} )(
    window.wp.blocks,
    window.wp.element,
    window.wp.i18n,
    window.wp.serverSideRender
);
