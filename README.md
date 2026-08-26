# local_ws_courselist

**Web service: platform course list**

## Description

`local_ws_courselist` is a Moodle local plugin exposing a single web service function that
returns the courses the calling user is allowed to see, with each course's id (`id`), full
name (`fullname`), short name (`shortname`) and the id of the category it belongs to
(`categoryid`).

Course visibility is delegated to Moodle's own `core_course_category` API, the same one used
by `core_course_search_courses`. This means the plugin honours `moodle/category:viewcourselist`
on every category context, requires `moodle/course:viewhiddencourses` before returning a hidden
course, and never returns the front page course.

## Requirements

- **Moodle**: 5.2 (2026042000) or later.
- **PHP**: 8.3 or later, as required by Moodle 5.2.

## Installation

1. Copy the plugin into your Moodle installation so that it lives at `local/ws_courselist`.
   On Moodle 5.x the web root is the `public` directory, so the full path is
   `public/local/ws_courselist`. The directory name must be `ws_courselist`, not
   `local_ws_courselist`, otherwise Moodle will reject the plugin.

   ```bash
   git clone https://github.com/mcruzel/local_ws_courselist.git public/local/ws_courselist
   ```

2. Visit *Site administration → Notifications* to complete the installation.
3. Enable web services and at least one protocol under
   *Site administration → Server → Web services*.
4. Create a token for an authorised user against the **List Courses Service**
   (shortname `local_ws_courselist`).

## Usage

### Function

`local_ws_courselist_get_courses`

### Parameters

| Name      | Type | Default | Description                                                              |
|-----------|------|---------|--------------------------------------------------------------------------|
| `page`    | int  | `0`     | Zero based page number.                                                   |
| `perpage` | int  | `0`     | Courses per page. Values below 1 or above 100 fall back to 100.           |

The response is capped at 100 courses per call. Iterate with `page` until you have collected
`total` courses.

### Response

```json
{
  "courses": [
    { "id": 2, "fullname": "Sample Course",  "shortname": "Sample",  "categoryid": 3 },
    { "id": 3, "fullname": "Another Course", "shortname": "Another", "categoryid": 3 }
  ],
  "total": 2,
  "warnings": []
}
```

An empty platform returns `"courses": []` with `"total": 0`. It is not an error.

### Example request

```bash
curl -X POST "https://your-moodle-site.example/webservice/rest/server.php" \
     -d "wstoken=YOUR_TOKEN" \
     -d "wsfunction=local_ws_courselist_get_courses" \
     -d "moodlewsrestformat=json" \
     -d "page=0" \
     -d "perpage=100"
```

## Testing

The plugin ships with a PHPUnit suite. From your Moodle root:

```bash
php public/admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --filter local_ws_courselist
```

## Privacy

The plugin stores no personal data. It implements
`\core_privacy\local\metadata\null_provider`.

## Author

Maxime Cruzel

## License

Licensed under the GNU General Public License v3 or later, the same licence as Moodle.
See [LICENSE](LICENSE).
