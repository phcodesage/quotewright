import { createContext, useContext } from 'react';

export const SessionContext = createContext(null);
export const useBusiness = () => useContext(SessionContext).business;
