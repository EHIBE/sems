import type { RouteDefinition } from './generated/wayfinder';

const API_PREFIX = '/api/v1';

export const publicStandings = (): RouteDefinition<'get'> => ({
    url: `${API_PREFIX}/public/standings`,
    method: 'get',
});

export const health = (): RouteDefinition<'get'> => ({
    url: `${API_PREFIX}/health`,
    method: 'get',
});

export const broadcastingAuth = (): RouteDefinition<'post'> => ({
    url: `${API_PREFIX}/broadcasting/auth`,
    method: 'post',
});
