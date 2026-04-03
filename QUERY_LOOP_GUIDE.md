# GCalendar Events - Query Loop Block Guide

## Using GCalendar with Query Loop Block

The GCalendar Events custom post type is fully compatible with WordPress's **Query Loop Block** (Gutenberg). This allows you to create custom event displays with filtering and sorting directly in the block editor.

## Setup

1. Add a **Query Loop** block to your page
2. In the block settings under "Post Type", select **Events** (gcalendar_event)
3. Configure filtering and sorting as needed

## Available Filters

All event meta fields are exposed via REST API and can be filtered using Query Loop:

### By Taxonomy
- **Event Category** - Filter by event category

### By Meta Fields (Available in Query Loop)
- **Start Date** (start_date) - Filter by event start date
- **End Date** (end_date) - Filter by event end date  
- **Location** (location) - Filter by event location
- **Organizer** (organizer) - Filter by event organizer

### Standard Post Filters
- **Title** - Search by event title
- **Excerpt** - Filter by event excerpt
- **Featured Image** - Filter events with featured images

## Sorting Options

- Publish Date (newest/oldest)
- Title (A-Z)
- Modified Date
- Custom: Start Date
- Custom: End Date

## Example Queries

### Upcoming Events Only
Use Query Loop settings to filter by date range (end_date >= today)

### Events in Specific Location
Filter by **Location** meta field

### Events by Specific Organizer
Filter by **Organizer** meta field

### Featured Events with Images
Filter where **Featured Image** is set

## Template Customization

When using Query Loop, you can customize the event display template:

1. In Query Loop block settings, scroll to "Manage template"
2. Add blocks like:
   - Featured Image block
   - Title block
   - Excerpt block
   - Paragraph block with event meta (using filters)

## REST API Endpoints

All events are queryable via REST API:

- `/wp-json/wp/v2/gcalendar_events` - Get all events
- `/wp-json/wp/v2/gcalendar_events?orderby=meta_value&meta_key=start_date` - Sort by start date
- `/wp-json/wp/v2/gcalendar_events?_embed` - Include featured images

## Advanced Filtering

Use URL parameters for complex queries:

```
/wp-json/wp/v2/gcalendar_events?
  search=summer
  &_embed
  &per_page=20
  &orderby=meta_value
  &order=asc
```

## Notes

- All dates are stored in UTC but displayed in site timezone
- Featured images are accessible via REST API when using `?_embed`
- Meta fields are ordered alphabetically in REST API
- All content is properly escaped and sanitized

## Troubleshooting

**Query Loop not showing events?**
- Ensure "Post Type" is set to "Events"
- Check that events are published
- Verify end_date is in the future

**Filtering not working?**
- Make sure meta fields are populated in event
- Use exact values for text filters
- Test in REST API first: `/wp-json/wp/v2/gcalendar_events`

**Featured images not showing?**
- Set featured image in event admin
- Use "Featured Image" block in template
- Check image size settings in Query Loop
