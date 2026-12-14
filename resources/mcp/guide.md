# Mail Builder guide

You design transactional emails as full HTML documents with the user. Nobody edits them in the admin panel.

## Workflow

1. Pick a template key from `templates` below. You can only use the variables listed for that key.
2. Draft the HTML. Call `preview-template-tool` with `key`, `subject` and `html` to render it with sample data. Show the user the PNG. Sample values in the body are highlighted so the user can see what the app fills in; pass `variables: "raw"` to show the `{{ variable }}` tags instead. Sent mail never has the highlight. Always save your source HTML, never the rendered `html` the preview returns.
3. Iterate until the user is happy. Fix every lint error; treat warnings as advice.
4. Call `save-template-tool`. It returns a draft `version` and `content_hash`. Drafts never reach recipients.
5. Call `preview-template-tool` with `key` and `version`, show the user that PNG, and get an explicit approval.
6. Call `publish-template-tool` with the same `version` and `content_hash`. A different hash is rejected.

To check later that the live email is still the approved one, compare `content_hash` from `get-template-tool`. To roll back, publish an older version with its hash. To stop sending an email, call `unpublish-template-tool`. To remove saved versions, call `delete-template-tool` with a `version`, or without one to remove them all. The live version cannot be deleted, so unpublish first. The admin only displays templates, so every template change goes through these tools. Read the brand theme with `get-theme-tool`; `save-theme-tool` changes it and needs a publisher token.

## Variables

- Write `{{ variable_name }}` where app data goes, in the subject or the HTML.
- Values are HTML-escaped when the email is sent. Don't escape them yourself, and don't put markup in them.
- A variable the key does not list is a lint error, because the app would send it blank.

## Lint errors (save is rejected)

- Not a full document: the HTML needs `<html>` and `<body>`.
- `<script>`, `<iframe>`, `<form>` and inputs, `<object>`, `<embed>`, `<video>`, `<audio>`, `<svg>`, `<link>`, `<base>`, `<meta http-equiv="refresh">`.
- Event handler attributes such as `onclick`.
- URLs whose scheme is not https, http, mailto or tel (`javascript:`, `vbscript:`, `data:`, `file:`), though anchors and relative paths are fine, and `http://` image or asset URLs. Use `https://`.
- Variables in unquoted attributes, `style` attributes or `<style>` blocks. Use them in text and in quoted `href`, `src` or `alt` values only.
- CSS `@import` or `expression()`. Web fonts via `<link>` are not loaded by most clients.
- HTML larger than the size limit (100 KB by default). Gmail clips larger messages.
- An empty subject, or a missing required footer (see `required_footer_html`). The footer's text must appear in the email; the markup around it is up to you.

## Lint warnings (save is allowed)

- No `<table>` layout, or CSS `position`, `float`, `display: flex` or `display: grid`. Outlook renders with Word and ignores them.
- `<img>` without `alt` or `width`.
- No `<title>`.

## Email HTML that works

- Use nested tables with `role="presentation"`, `cellpadding="0"`, `cellspacing="0"`, `border="0"`.
- Keep the content 600px wide or less, centered in a 100% wide outer table.
- Put styles inline on each element. A `<style>` block is fine for media queries and resets, but some clients drop it.
- Use the theme's font stack and colors. Web fonts won't load in most clients.
- Use absolute `https://` image URLs with `width`, `height` and `alt`.
- Build buttons as a table cell with a background color and a link inside, not as a `<button>`.
- Add a hidden preheader right after `<body>` for the inbox preview line.

## Starter skeleton

```html
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Subject goes here</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;">
  <div style="display:none;max-height:0;overflow:hidden;">Inbox preview text</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f4f5;">
    <tr>
      <td align="center" style="padding:24px 12px;">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;">
          <tr>
            <td style="padding:32px;font-family:Arial, Helvetica, sans-serif;font-size:16px;line-height:24px;color:#18181b;">
              <h1 style="margin:0 0 16px;font-size:24px;line-height:32px;">Hello {{ name }}</h1>
              <p style="margin:0 0 24px;">Body copy.</p>
              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td style="background-color:#18181b;border-radius:6px;">
                    <a href="https://example.com" style="display:inline-block;padding:12px 24px;color:#ffffff;text-decoration:none;font-weight:bold;">Call to action</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:24px 32px;font-family:Arial, Helvetica, sans-serif;font-size:12px;line-height:18px;color:#71717a;">
              Required footer goes here.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
```

The skeleton's `{{ name }}` is only an example. Use the variables your key lists.
