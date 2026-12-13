import { useCallback, useEffect, useState } from 'react';
import api, { errMsg, errCode } from './api';

/** Charge une ressource GET. url=null → ne charge pas. */
export default function useFetch(url, params) {
  const [state, setState] = useState({ data: null, loading: !!url, error: null, code: null });
  const [tick, setTick] = useState(0);
  const key = JSON.stringify(params || {});

  useEffect(() => {
    if (!url) return undefined;
    let alive = true;
    setState((s) => ({ ...s, loading: true, error: null, code: null }));
    api.get(url, { params: JSON.parse(key) })
      .then((r) => alive && setState({ data: r.data, loading: false, error: null, code: null }))
      .catch((e) => alive && setState({ data: null, loading: false, error: errMsg(e), code: errCode(e) }));
    return () => { alive = false; };
  }, [url, key, tick]);

  const reload = useCallback(() => setTick((t) => t + 1), []);
  return { ...state, reload };
}
