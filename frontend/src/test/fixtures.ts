import type { components } from '@/api/schema'

type Me = components['schemas']['Me']

export function aMe(overrides: Partial<Me> = {}): Me {
  return {
    id: 1,
    name: 'Lena Fischer',
    email: 'lena@acme.com',
    role: 'owner',
    role_label: 'Owner',
    timezone: 'Europe/Berlin',
    workspace: {
      id: 1,
      name: 'Acme Analytics',
      slug: 'acme-analytics',
      timezone: 'Europe/Berlin',
      inbound_address: 'acme-analytics@inbound.localhost',
    },
    permissions: {
      manage_users_and_teams: true,
      manage_settings: true,
      reply_to_customers: true,
      merge_tickets: true,
      delete_workspace: true,
    },
    ...overrides,
  }
}
