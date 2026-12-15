# Mail Builder guide

You design transactional emails as full HTML documents with the user. People can edit the text of a template in the admin panel, but layout, colors and HTML stay with you.

## Workflow

1. Pick a template key from `templates` below. You can only use the variables listed for that key.
2. Draft the HTML. Call `preview-template-tool` with `key`, `subject` and `html` to render it with sample data. Show the user the PNG. Sample values in the body are highlighted so the user can see what the app fills in; pass `variables: "raw"` to show the `{{ variable }}` tags instead. Sent mail never has the highlight. Always save your source HTML, never the rendered `html` the preview returns.
3. Iterate until the user is happy. Fix every lint error; treat warnings as advice.
4. Call `save-template-tool`. It returns a draft `version` and `content_hash`. Drafts never reach recipients.
5. Call `preview-template-tool` with `key` and `version`, show the user that PNG, and get an explicit approval.
6. Call `publish-template-tool` with the same `version` and `content_hash`. A different hash is rejected.

To check later that the live email is still the approved one, compare `content_hash` from `get-template-tool`. To roll back, publish an older version with its hash. To stop sending an email, call `unpublish-template-tool`. To remove saved versions, call `delete-template-tool` with a `version`, or without one to remove them all. The live version cannot be deleted, so unpublish first. The admin's text editor saves new drafts from people, with a note like "Text edited by …", so check `get-template-tool` for the latest version before you change a template. Every layout or HTML change goes through these tools. Read the brand theme with `get-theme-tool`; `save-theme-tool` changes it and needs a publisher token.

## Editable text

Mark each block of text people may reword with `data-mb-editable="name"`, using a short unique name such as `intro`, `cta-label` or `closing`. Put it on the element that holds only the text: a `p`, a heading, an `li`, or the `a` of a button, so its label is edited and its `href` and styles stay yours. The admin editor changes only the text between that element's tags (bold, italic, links and variables), never its attributes or anything outside it. Do not mark an element that contains layout tags such as tables or divs, or theme tags. When a template has no markers, every text-only block is editable.

## Brand theme tags

The brand theme (colors, font, logo, footer) is applied when the email is rendered, for every send and every preview, including emails that are already live. Do not copy theme values into the HTML. Write theme tags instead, and a theme change reaches the email without a new version:

- `{{ theme.background_color }}`, `{{ theme.body_color }}`, `{{ theme.text_color }}`, `{{ theme.muted_color }}`, `{{ theme.link_color }}`, `{{ theme.button_background }}`, `{{ theme.button_text }}` for colors.
- `{{ theme.font_family }}`, `{{ theme.font_size }}`, `{{ theme.content_width }}`, `{{ theme.logo_width }}` for type and layout.
- `{{ theme.logo }}` expands to the logo image, or to nothing when no logo is set. Put it in the body.
- `{{ theme.footer }}` expands to the required footer. Put it where the footer goes, and do not type the footer text yourself.

Value tags are safe in text, attributes and `style` attributes. `{{ theme.logo }}` and `{{ theme.footer }}` expand to markup, so they go in the body and never inside a tag, `<style>` or `<title>`. Theme tags work in the HTML only, not the subject. `theme_tags` in the guide output lists every tag and its current value. A typed copy of a theme color is a lint warning. A typed copy of the footer still passes lint, but it will not follow footer changes.

An email saved before theme tags existed keeps the colors and footer it was saved with. To bring it under the theme, save a new version that replaces them with tags, preview it, and publish it.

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
- An empty subject, an unknown `{{ theme.… }}` tag, a theme block tag inside a tag, `<style>` or `<title>`, or a missing footer when the theme has one. Put `{{ theme.footer }}` where the footer goes.

## Lint warnings (save is allowed)

- No `<table>` layout, or CSS `position`, `float`, `display: flex` or `display: grid`. Outlook renders with Word and ignores them.
- `<img>` without `alt` or `width`.
- No `<title>`.

## Email HTML that works

- Use nested tables with `role="presentation"`, `cellpadding="0"`, `cellspacing="0"`, `border="0"`.
- Keep the content 600px wide or less, centered in a 100% wide outer table.
- Put styles inline on each element. A `<style>` block is fine for media queries and resets, but some clients drop it.
- Use the theme tags for the font stack and colors. Web fonts won't load in most clients.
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
<body style="margin:0;padding:0;background-color:{{ theme.background_color }};">
  <div style="display:none;max-height:0;overflow:hidden;">Inbox preview text</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ theme.background_color }};">
    <tr>
      <td align="center" style="padding:24px 12px;">
        <table role="presentation" width="{{ theme.content_width }}" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:{{ theme.content_width }}px;background-color:{{ theme.body_color }};">
          <tr>
            <td style="padding:24px 32px 0;">{{ theme.logo }}</td>
          </tr>
          <tr>
            <td style="padding:32px;font-family:{{ theme.font_family }};font-size:{{ theme.font_size }}px;line-height:24px;color:{{ theme.text_color }};">
              <h1 style="margin:0 0 16px;font-size:24px;line-height:32px;">Hello {{ name }}</h1>
              <p style="margin:0 0 24px;">Body copy.</p>
              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td style="background-color:{{ theme.button_background }};border-radius:6px;">
                    <a href="https://example.com" style="display:inline-block;padding:12px 24px;color:{{ theme.button_text }};text-decoration:none;font-weight:bold;">Call to action</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:24px 32px;font-family:{{ theme.font_family }};font-size:12px;line-height:18px;color:{{ theme.muted_color }};">
              {{ theme.footer }}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
```

The skeleton's `{{ name }}` is only an example. Use the variables your key lists. The skeleton gets every color, the font, the logo and the footer from theme tags, so it follows the brand theme.
