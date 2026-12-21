// Sends every request on the zone (your site, free subdomains, seller domains) to the host.
// Variables: ORIGIN_HOST (text, the address Pxxl gives you) and EDGE_SECRET (secret).
export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const publicHost = url.hostname;

    if (url.protocol === 'http:' && !url.pathname.startsWith('/.well-known/')) {
      url.protocol = 'https:';
      return Response.redirect(url.toString(), 301);
    }

    url.protocol = 'https:';
    url.hostname = env.ORIGIN_HOST;

    const headers = new Headers(request.headers);
    headers.set('X-Pagezo-Host', publicHost);
    headers.set('X-Pagezo-Edge', env.EDGE_SECRET);
    headers.set('X-Pagezo-Ip', request.headers.get('CF-Connecting-IP') || '');

    return fetch(new Request(url, {
      method: request.method,
      headers,
      body: request.body,
      redirect: 'manual',
    }));
  },
};
