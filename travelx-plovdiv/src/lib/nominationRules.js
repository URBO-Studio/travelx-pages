// The nomination form's checks before sending (2.2.11), the same rules as the server, so a visitor
// learns about a mistake at once instead of after a refused request:
//   - the plugin (wordpress/travelx-plovdiv.php, txpv_nomination) and the Apps Script
//     (validateNomination_ in backend/google-apps-script/Nominations.gs) clean the name the same
//     way (cleanText_), count its length in JavaScript units, and require an email that passes both
//     the script's pattern and WordPress's is_email (which allows only Latin letters, digits and
//     !#$%&'*+/=?^_`{|}~.- before the @, and at least 6 characters in all).
// backend/test/nomination-rules.test.mjs checks these against the Apps Script's own functions.
export const NOMINEE_MAX = 150
export const EMAIL_MAX = 254
export const MIN_FILL_MS = 2000 // the server's TXPV_NOMINATION_MIN_MS

/** The Apps Script's cleanText_: control, zero-width and direction characters out, spaces collapsed, trimmed. */
export function cleanText(value) {
  return String(value ?? '')
    // eslint-disable-next-line no-control-regex -- matching control characters is the point (cleanText_)
    .replace(/[\u0000-\u001F\u007F-\u009F\u200B-\u200F\u2028-\u202E\u2060-\u206F\uFEFF]/g, ' ')
    .replace(/[\s\u00A0\u1680\u2000-\u200A\u2028\u2029\u202F\u205F\u3000\uFEFF]+/g, ' ')
    .trim()
}

/** '' when fine, otherwise 'required' or 'long'. */
export function nomineeProblem(value) {
  const name = cleanText(value)
  if (!name) return 'required'
  return name.length > NOMINEE_MAX ? 'long' : '' // String.length counts in JavaScript units, as the server does
}

// the Apps Script's isEmail_ domain part, and WordPress is_email's characters before the @
const DOMAIN = '[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*\\.[A-Za-z]{2,}'
const EMAIL = new RegExp(`^[A-Za-z0-9!#$%&'*+/=?^_\`{|}~.-]+@${DOMAIN}$`)

/** '' when fine, otherwise 'required' or 'invalid'. */
export function emailProblem(value) {
  const email = String(value ?? '').trim()
  if (!email) return 'required'
  return email.length >= 6 && email.length <= EMAIL_MAX && EMAIL.test(email) ? '' : 'invalid'
}
