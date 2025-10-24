import { Assignment } from "@/types";

interface RoutePlanResponse {
  status: string;
  routes: Array<{
    assignment_id: string;
    vehicle_id: number;
    driver_id: number;
    start_location: string;
    end_location: string;
    optimized_path: { lat: number; lng: number };
    estimated_time: string;
    estimated_distance: string;
    fuel_consumption: string;
  }>;
  overall_metrics: {
    total_time_saved: string;
    total_fuel_saved: string;
  };
}

interface MatchedAssignmentsResponse {
  assignment_id: string;
  matched_vehicle: any; // Define a proper interface for Vehicle model if needed
  matched_driver: any; // Define a proper interface for Driver model if needed
}[]

interface SharedOpportunitiesResponse {
  assignments: string[];
  estimated_savings: string;
  suggested_route_modifications: string;
}[]

interface EfficiencyMetricsResponse {
  total_distance_optimized_km: number;
  total_time_optimized_hours: number;
  average_fuel_savings_percent: number;
  assignments_combined_count: number;
}

export class RouteOptimizationApiService {
  private static instance: RouteOptimizationApiService;
  private baseUrl = '/api/transport/route-optimization';

  static getInstance(): RouteOptimizationApiService {
    if (!RouteOptimizationApiService.instance) {
      RouteOptimizationApiService.instance = new RouteOptimizationApiService();
    }
    return RouteOptimizationApiService.instance;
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
   * Plan optimal routes for a set of assignments.
   */
  async planRoutes(assignmentIds: string[], options: any = {}): Promise<RoutePlanResponse> {
    return this.fetchApi<RoutePlanResponse>(`${this.baseUrl}/plan-routes`, {
      method: 'POST',
      body: JSON.stringify({ assignment_ids: assignmentIds, options }),
    });
  }

  /**
   * Match vehicles and drivers to pending assignments.
   */
  async matchAssignments(
    pendingAssignmentIds: string[],
    availableVehicleIds: number[],
    availableDriverIds: number[]
  ): Promise<MatchedAssignmentsResponse> {
    return this.fetchApi<MatchedAssignmentsResponse>(`${this.baseUrl}/match-assignments`, {
      method: 'POST',
      body: JSON.stringify({
        pending_assignment_ids: pendingAssignmentIds,
        available_vehicle_ids: availableVehicleIds,
        available_driver_ids: availableDriverIds,
      }),
    });
  }

  /**
   * Detect shared transportation opportunities.
   */
  async detectOpportunities(upcomingAssignmentIds: string[]): Promise<SharedOpportunitiesResponse> {
    return this.fetchApi<SharedOpportunitiesResponse>(`${this.baseUrl}/detect-opportunities`, {
      method: 'POST',
      body: JSON.stringify({ upcoming_assignment_ids: upcomingAssignmentIds }),
    });
  }

  /**
   * Get efficiency metrics for route optimization.
   */
  async getEfficiencyMetrics(optimizedRoutes: any): Promise<EfficiencyMetricsResponse> {
    return this.fetchApi<EfficiencyMetricsResponse>(`${this.baseUrl}/efficiency-metrics`, {
      method: 'POST',
      body: JSON.stringify({ optimized_routes: optimizedRoutes }),
    });
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const routeOptimizationApiService = RouteOptimizationApiService.getInstance();
