import { siteData, type FaqItem } from './siteData';

export interface BreadcrumbItem {
  href: string;
  label: string;
}

export function websiteSchema() {
  return {
    '@context': 'https://schema.org',
    '@type': 'WebSite',
    '@id': `${siteData.domain}/#website`,
    name: siteData.name,
    alternateName: 'regresjalbl.pl',
    url: siteData.domain,
    inLanguage: siteData.language,
    description:
      'Praktyczny przewodnik po regresji LBL i Life Between Lives oraz informacje o sesjach prowadzonych przez Instytut Regresji.'
  };
}

export function personSchema() {
  return {
    '@context': 'https://schema.org',
    '@type': 'Person',
    '@id': `${siteData.domain}/o-macieju/#person`,
    name: siteData.author.name,
    url: new URL('/o-macieju/', siteData.domain).toString(),
    jobTitle: 'Prowadzący sesje regresji LBL i regresji duchowej',
    description: siteData.author.description,
    knowsAbout: [
      'regresja duchowa',
      'regresja poprzednich wcieleń',
      'regresja między wcieleniami',
      'Life Between Lives',
      'hipnoza regresyjna',
      'integracja psychologiczno-duchowa'
    ],
    worksFor: {
      '@type': 'Organization',
      '@id': `${siteData.instituteLink.url}#organization`,
      name: siteData.instituteLink.label,
      url: siteData.instituteLink.url
    }
  };
}

export function organizationSchema() {
  return {
    '@context': 'https://schema.org',
    '@type': 'Organization',
    '@id': `${siteData.instituteLink.url}#organization`,
    name: siteData.instituteLink.label,
    url: siteData.instituteLink.url,
    email: siteData.contact.email,
    telephone: siteData.contact.phone,
    contactPoint: {
      '@type': 'ContactPoint',
      contactType: 'reservations',
      telephone: siteData.contact.phone,
      email: siteData.contact.email,
      availableLanguage: 'Polish'
    }
  };
}

export function serviceSchema() {
  const url = new URL('/sesja/', siteData.domain).toString();

  return {
    '@context': 'https://schema.org',
    '@type': 'Service',
    '@id': `${url}#service`,
    name: 'Regresja między wcieleniami LBL',
    serviceType: 'Regresja Life Between Lives',
    provider: {
      '@type': 'Organization',
      '@id': `${siteData.instituteLink.url}#organization`,
      name: siteData.instituteLink.label,
      url: siteData.instituteLink.url,
      telephone: siteData.contact.phone,
      email: siteData.contact.email
    },
    areaServed: {
      '@type': 'Country',
      name: 'Polska'
    },
    url,
    description:
      'Pogłębiona sesja regresji LBL poświęcona doświadczeniu życia między wcieleniami, obejmująca przygotowanie, prowadzenie i integrację. Dostępna online oraz stacjonarnie w Rzeszowie.',
    offers: {
      '@type': 'Offer',
      url: new URL('/sesja/#kontakt', siteData.domain).toString(),
      priceCurrency: 'PLN',
      priceSpecification: { '@type': 'PriceSpecification', minPrice: 1200, priceCurrency: 'PLN' },
      availability: 'https://schema.org/InStock'
    },
    availableChannel: {
      '@type': 'ServiceChannel',
      serviceUrl: new URL('/sesja/#kontakt', siteData.domain).toString(),
      servicePhone: {
        '@type': 'ContactPoint',
        telephone: siteData.contact.phone,
        contactType: 'consultation'
      }
    }
  };
}

export function breadcrumbSchema(items: BreadcrumbItem[]) {
  const trail = [{ href: '/', label: 'Strona główna' }, ...items];

  return {
    '@context': 'https://schema.org',
    '@type': 'BreadcrumbList',
    itemListElement: trail.map((item, index) => ({
      '@type': 'ListItem',
      position: index + 1,
      name: item.label,
      item: new URL(item.href, siteData.domain).toString()
    }))
  };
}

export function faqSchema(items: FaqItem[]) {
  return {
    '@context': 'https://schema.org',
    '@type': 'FAQPage',
    mainEntity: items.map((item) => ({
      '@type': 'Question',
      name: item.question,
      acceptedAnswer: {
        '@type': 'Answer',
        text: item.answer
      }
    }))
  };
}

export function articleSchema(path: string, headline: string, description: string) {
  return {
    '@context': 'https://schema.org',
    '@type': 'Article',
    headline,
    description,
    url: new URL(path, siteData.domain).toString(),
    inLanguage: siteData.language,
    author: {
      '@type': 'Organization',
      '@id': `${siteData.domain}/#publisher`,
      name: siteData.name,
      url: siteData.domain
    },
    publisher: {
      '@type': 'Organization',
      '@id': `${siteData.domain}/#publisher`,
      name: siteData.name,
      url: siteData.domain
    },
    image: new URL(siteData.defaultImage, siteData.domain).toString(),
    mainEntityOfPage: new URL(path, siteData.domain).toString()
  };
}

export function blogPostingSchema(
  path: string,
  headline: string,
  description: string,
  datePublished: string,
  dateModified: string
) {
  const url = new URL(path, siteData.domain).toString();

  return {
    '@context': 'https://schema.org',
    '@type': 'BlogPosting',
    headline,
    description,
    url,
    mainEntityOfPage: url,
    inLanguage: siteData.language,
    datePublished,
    dateModified,
    image: new URL(siteData.defaultImage, siteData.domain).toString(),
    author: {
      '@type': 'Organization',
      '@id': `${siteData.domain}/#publisher`,
      name: siteData.name,
      url: siteData.domain
    },
    publisher: {
      '@type': 'Organization',
      '@id': `${siteData.domain}/#publisher`,
      name: siteData.name,
      url: siteData.domain,
      logo: {
        '@type': 'ImageObject',
        url: new URL('/favicon.png', siteData.domain).toString()
      }
    }
  };
}
