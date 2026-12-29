import { useEffect, useState } from 'react';
import { get } from '@/lib/api';

/**
 * The answer of GET /api{path} for one key: a new key (page, language, a change) asks again, and an old answer is
 * never shown while the new one loads (null means loading). When only `refresh` changes, the answer on the screen stays
 * until the new one takes its place, and also when that request gets no clear answer.
 */
export function useAnswer(path, key, language, refresh = 0) {
    const [answer, setAnswer] = useState(null);

    useEffect(() => {
        let current = true;
        get(path, language).then((result) => {
            if (!current) {
                return;
            }
            const unclear = result.status === 0 || result.status === 429 || result.status >= 500;
            setAnswer((shown) =>
                unclear && shown?.key === key && shown.result.status === 200 ? shown : { key, result },
            );
        });

        return () => {
            current = false;
        };
    }, [path, key, language, refresh]);

    return answer?.key === key ? answer.result : null;
}
