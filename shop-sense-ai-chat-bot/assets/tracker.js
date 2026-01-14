// (function () {

//   const API_URL =
//     "https://homeomorphous-strangledly-sherman.ngrok-free.dev/events/track";

//   function getOrSet(key, storage, gen) { 
//     let v = storage.getItem(key);
//     if (!v) {
//       v = gen();
//       storage.setItem(key, v);
//     }
//     return v;
//   }

//   function anonId() {
//     return getOrSet(
//       "ssai_anon_id",
//       localStorage,
//       () => "anon_" + crypto.randomUUID()
//     );
//   }

//   function sessionId() {
//   return getOrSet(
//     "ssai_session_id",
//     sessionStorage,
//     () => crypto.randomUUID()
//   );
// }

//   window.ssaiTrack = function (eventType, metadata = {}) {

//     const payload = {
//       session_id: sessionId(),
//       anonymous_id: anonId(),
//       email: window.SSAI_CONTEXT?.email || null,

//       event_type: eventType,
//       event_source: "WooCommerce",

//       page: {
//         page_type: window.SSAI_CONTEXT?.page_type,
//         url: location.pathname
//       },

//       metadata: metadata
//     };

//     fetch(API_URL, {
//       method: "POST",
//       headers: {
//         "Content-Type": "application/json",
//         "Authorization": "Bearer " + window.SSAI_CONTEXT.api_key,
//         "X-Site-URL": window.SSAI_CONTEXT?.site_url
//       },
//       body: JSON.stringify(payload)
//     });
//   };

// })();
(function () {

  const API_URL =
    "https://homeomorphous-strangledly-sherman.ngrok-free.dev/events/track";

  function getOrSet(key, storage, gen) {
    let v = storage.getItem(key);
    if (!v) {
      v = gen();
      storage.setItem(key, v);
    }
    return v;
  }

  function anonId() {
    return getOrSet(
      "ssai_anon_id",
      localStorage,
      () => "anon_" + crypto.randomUUID()
    );
  }

  function sessionId() {
    return getOrSet(
      "ssai_session_id",
      sessionStorage,
      () => crypto.randomUUID()   // ✅ UUID only
    );
  }

  window.ssaiTrack = function (eventType, metadata = {}) {

    if (!window.SSAI_CONTEXT || !window.SSAI_CONTEXT.api_key) {
      return; // safety guard
    }

    const payload = {
      site_url: window.SSAI_CONTEXT.site_url,   // ✅ backend expects this

      session_id: sessionId(),
      anonymous_id: anonId(),
      email: window.SSAI_CONTEXT.email,

      event_type: eventType,
      event_source:"woocommerce",

      page: {
        page_type: window.SSAI_CONTEXT.page_type,
        url: location.pathname
      },

      metadata: metadata
    };

    fetch(API_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Authorization": "Bearer " + window.SSAI_CONTEXT.api_key,
        "X-Site-URL": window.SSAI_CONTEXT.site_url
      },
      body: JSON.stringify(payload)
    });
  };

})();
