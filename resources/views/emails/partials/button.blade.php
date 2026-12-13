{{--
    The one button.

    It is an anchor with words in it, not an image, so it stays readable and
    clickable when a client blocks images: the whole point of a link in a
    message. The padding sits on the anchor so the whole shape is the target,
    and the cell carries the colour because Outlook ignores padding on an
    inline element. The orange is the theme's own, one step deeper than the
    accent so white words on it stay legible.
--}}
<table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0" style="margin: 6px auto 22px; border-collapse: separate;">
    <tr>
        <td align="center" bgcolor="#ee390f" style="background-color: #ee390f; border-radius: 4px;">
            <a href="{{ $url }}" style="display: inline-block; padding: 13px 26px; font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif; font-size: 16px; font-weight: bold; line-height: 1.2; color: #ffffff; text-decoration: none; border-radius: 4px;">{{ $label }}</a>
        </td>
    </tr>
</table>
