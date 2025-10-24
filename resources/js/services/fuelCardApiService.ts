import { FuelCard, FuelTransaction } from "@/types";

interface FuelCardResponse extends FuelCard {}
interface FuelCardListResponse { data: FuelCard[]; links: any; meta: any; }
interface FuelTransactionListResponse { data: FuelTransaction[]; links: any; meta: any; }

interface FuelCardReportResponse {
  total_volume_liters: number;
  total_cost: number;
  transactions_count: number;
  average_transaction_cost: number;
  cost_by_card: { [key: string]: number };
  cost_by_vehicle: { [key: string]: number };
  cost_by_fuel_type: { [key: string]: number };
  recent_transactions: FuelTransaction[];
}

export class FuelCardApiService {
  private static instance: FuelCardApiService;
  private baseUrl = '/api/transport/fuel-cards';

  static getInstance(): FuelCardApiService {
    if (!FuelCardApiService.instance) {
      FuelCardApiService.instance = new FuelCardApiService();
    }
    return FuelCardApiService.instance;
  }

  private async fetchApi<T>(url: string, options?: RequestInit): Promise<T> {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': this.getCsrfToken(),
        ...(options?.headers || {}),
      },
      credentials: 'same-origin',
    });

    if (!response.ok) {
      const errorData = await response.json();
      throw new Error(errorData.message || `API request failed with status ${response.status}`);
    }
    return response.json();
  }

  /**
   * Get all fuel cards.
   */
  async getAllFuelCards(params?: { status?: string; card_type?: string; provider?: string; per_page?: number }): Promise<FuelCardListResponse> {
    const query = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetchApi<FuelCardListResponse>(`${this.baseUrl}?${query}`);
  }

  /**
   * Create a new fuel card.
   */
  async createFuelCard(data: Omit<FuelCard, 'id' | 'created_at' | 'updated_at' | 'assignedTo' | 'creator' | 'transactions'>): Promise<FuelCardResponse> {
    return this.fetchApi<FuelCardResponse>(this.baseUrl, {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  /**
   * Get a specific fuel card by ID.
   */
  async getFuelCardById(id: number): Promise<FuelCardResponse> {
    return this.fetchApi<FuelCardResponse>(`${this.baseUrl}/${id}`);
  }

  /**
   * Update a specific fuel card by ID.
   */
  async updateFuelCard(id: number, data: Partial<Omit<FuelCard, 'id' | 'created_at' | 'updated_at' | 'assignedTo' | 'creator' | 'transactions'>>): Promise<FuelCardResponse> {
    return this.fetchApi<FuelCardResponse>(`${this.baseUrl}/${id}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  }

  /**
   * Delete a specific fuel card by ID.
   */
  async deleteFuelCard(id: number): Promise<{ message: string }> {
    return this.fetchApi<{ message: string }>(`${this.baseUrl}/${id}`, {
      method: 'DELETE',
    });
  }

  /**
   * Sync transactions for a specific fuel card from external provider.
   */
  async syncFuelCardTransactions(id: number): Promise<{ message: string; result: any }> {
    return this.fetchApi<{ message: string; result: any }>(`${this.baseUrl}/${id}/sync-transactions`, {
      method: 'POST',
    });
  }

  /**
   * Get usage report for fuel cards.
   */
  async getFuelCardUsageReport(params?: { start_date?: string; end_date?: string; fuel_card_id?: number; card_type?: string; provider?: string; vehicle_id?: number; driver_id?: number }): Promise<FuelCardReportResponse> {
    const query = new URLSearchParams(params as Record<string, string>).toString();
    return this.fetchApi<FuelCardReportResponse>(`${this.baseUrl}/reports/usage?${query}`);
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const fuelCardApiService = FuelCardApiService.getInstance();
