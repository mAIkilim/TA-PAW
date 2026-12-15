import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { ambilJson } from '../api.js';

const DiscoveryContext = createContext(null);

export function DiscoveryProvider({ children }) {
    const [konser, setKonser] = useState([]);
    const [memuat, setMemuat] = useState(true);
    const [galat, setGalat] = useState(null);
    const [attempt, setAttempt] = useState(0);
    const cobaLagi = useCallback(() => {
        setMemuat(true);
        setAttempt(value => value + 1);
    }, []);

    useEffect(() => {
        let cancelled = false;
        setMemuat(true);
        setGalat(null);
        ambilJson('/konser')
            .then(result => { if (!cancelled) setKonser(result.data); })
            .catch(error => { if (!cancelled) setGalat(error.message); })
            .finally(() => { if (!cancelled) setMemuat(false); });
        return () => { cancelled = true; };
    }, [attempt]);

    const daftarKota = [...new Set(konser.map(item => item.kota).filter(Boolean))].sort();
    return (
        <DiscoveryContext.Provider value={{ konser, daftarKota, memuat, galat, cobaLagi }}>
            {children}
        </DiscoveryContext.Provider>
    );
}

export function useDiscovery() {
    return useContext(DiscoveryContext);
}
