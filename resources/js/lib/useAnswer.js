import { useEffect, useState } from 'react';
import { get } from '@/lib/api';

/**
 * The answer of GET /api{path} for one key: a new key (page, language, a change) asks again, and an old answer is
 * never shown while the new one loads (null means loading).
 */
export function useAnswer(path, key, language) {
    const [answer, setAnswer] = useState(null);

    useEffect(() => {
        let current = true;
        get(path, language).then((result) => current && setAnswer({ key, result }));

        return () => {
            current = false;
        };
    }, [path, key, language]);

    return answer?.key === key ? answer.result : null;
}
