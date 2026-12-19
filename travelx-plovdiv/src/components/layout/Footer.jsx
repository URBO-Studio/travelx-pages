import { CONTACTS, LEGAL_URLS } from '../../content/contacts.js'
import { useContent } from '../../i18n/hooks.js'
import { asset } from '../../lib/paths.js'
import InstitutionalSupport from '../ui/InstitutionalSupport.jsx'
import Organizers from '../ui/Organizers.jsx'

// Icon paths copied from the original footer.
const ICONS = {
  mail: { size: 12, d: 'M2 6.5A2.5 2.5 0 014.5 4h15A2.5 2.5 0 0122 6.5v.3l-10 6-10-6zM2 9.1V17.5A2.5 2.5 0 004.5 20h15a2.5 2.5 0 002.5-2.5V9.1l-10 6z' },
  phone: { size: 12, d: 'M6.6 10.8a15.1 15.1 0 006.6 6.6l2.2-2.2a1 1 0 011-.25 11.4 11.4 0 003.6.57 1 1 0 011 1V20a1 1 0 01-1 1A17 17 0 013 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.45.57 3.57a1 1 0 01-.25 1z' },
  facebook: { size: 12, d: 'M13.5 21v-8h2.7l.4-3.1h-3.1V7.9c0-.9.25-1.5 1.55-1.5H16.7V3.6c-.29-.04-1.28-.12-2.43-.12-2.4 0-4.05 1.47-4.05 4.17V9.9H7.5V13h2.72v8z' },
  linkedin: { size: 11, d: 'M6.94 5A1.94 1.94 0 113 5a1.94 1.94 0 013.94 0zM3.2 8.4h3.5V21H3.2zM10 8.4h3.35v1.72h.05c.47-.85 1.6-1.75 3.3-1.75 3.53 0 4.18 2.2 4.18 5.07V21h-3.5v-6.14c0-1.46-.03-3.35-2.06-3.35-2.06 0-2.38 1.6-2.38 3.25V21H10z' },
}

// Original .footer: contacts / logo / legal links, then the organisers and the credits.
export default function Footer() {
  const { footer } = useContent()

  return (
    <footer id="contacts" className="pt-(--section-y) pb-(--s-6)">
      {/* one section gap above, like between all the sections (02.12.2026; it was --s-9) */}
      <div className="wrap">
        <div className="grid grid-cols-[1fr_auto_1fr] items-start gap-(--s-7) max-900:grid-cols-1 max-900:text-center">
          <div>
            <h4 className="mb-(--s-4) text-t-lg font-semibold">{footer.contactHeading}</h4>
            <div className="grid gap-(--s-2)">
              {CONTACTS.map((c) => {
                const icon = ICONS[c.icon]
                return (
                  <a
                    key={c.href}
                    href={c.href}
                    {...(c.external ? { target: '_blank', rel: 'noopener' } : {})}
                    className="flex w-fit items-center gap-(--s-3) text-text-soft transition-colors duration-200 ease-brand hover:text-text max-900:mx-auto"
                  >
                    <i className="grid size-[22px] flex-none place-items-center rounded-[50%] bg-gold-500 text-ink">
                      <svg width={icon.size} height={icon.size} viewBox="0 0 24 24" fill="currentColor"><path d={icon.d} /></svg>
                    </i>
                    {c.label}
                  </a>
                )
              })}
            </div>
          </div>
          <div>
            <a href="#top">
              <img src={asset('logo-travelx.webp')} alt="TravelX Conference" width="404" height="120" loading="lazy" className="mx-auto h-[46px] w-auto" />
            </a>
          </div>
          <div className="text-right max-900:text-center">
            <h4 className="mb-(--s-4) text-t-lg font-semibold">{footer.legalHeading}</h4>
            <div className="grid justify-items-end gap-(--s-2) max-900:justify-items-center">
              {LEGAL_URLS.map((href, i) => (
                <a key={href} href={href} target="_blank" rel="noopener" className="text-text-soft transition-colors duration-200 hover:text-text">
                  {footer.legal[i]}
                </a>
              ))}
              {/* reopens the cookie settings (CookieConsent.jsx), to change or withdraw consent;
                  only while tracking is switched on in the build (window.txpvConsent.enabled) */}
              {window.txpvConsent?.enabled && <button
                type="button"
                aria-haspopup="dialog"
                onClick={() => window.dispatchEvent(new Event('txpv:cookie-settings'))}
                className="cursor-pointer text-text-soft transition-colors duration-200 hover:text-text"
              >
                {footer.cookieSettings}
              </button>}
            </div>
          </div>
        </div>

        <div className="mt-(--s-8) flex flex-col items-center gap-(--s-4)">
          <span className="text-text-soft">{footer.organizedBy}</span>
          <Organizers order="footer" loading="lazy" className="justify-center max-600:gap-[22px]" />
          {/* the Ministry of Tourism's official support, smaller than the organisers */}
          <InstitutionalSupport variant="footer" className="mt-(--s-3) justify-center" />
        </div>

        <p className="mt-(--s-6) text-center text-t-sm text-text-soft">
          {footer.copyright.map((run, i) => (run.bold ? <b key={i} className="font-semibold text-text">{run.bold}</b> : run.text))}
        </p>
      </div>
    </footer>
  )
}
