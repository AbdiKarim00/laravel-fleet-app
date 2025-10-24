import React, { useState, useEffect } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { 
    Car, 
    Fuel, 
    Clock, 
    MapPin, 
    AlertTriangle, 
    CheckCircle,
    Calculator,
    FileText,
    Users,
    Wrench
} from 'lucide-react';

interface Trip {
    id: number;
    trip_number: string;
    status: string;
    origin: string;
    destination: string;
    scheduled_departure: string;
    scheduled_return: string;
    assignment: {
        driver: {
            id: number;
            name: string;
            license_number: string;
        };
        vehicle: {
            id: number;
            registration_number: string;
            make: string;
            model: string;
            current_mileage?: number;
        };
    };
    passenger_count: number;
    estimated_distance_km?: number;
}

interface CompletionFormData {
    start_odometer_km: string;
    end_odometer_km: string;
    fuel_used_litres: string;
    fuel_cost: string;
    fuel_refills: Array<{
        location: string;
        litres: string;
        cost: string;
        receipt_number: string;
    }>;
    actual_departure: string;
    actual_return: string;
    vehicle_condition_start: string;
    vehicle_condition_end: string;
    issues_reported: string;
    maintenance_notes: string;
    completion_remarks: string;
    passenger_feedback: Array<{
        name: string;
        rating: string;
        comments: string;
    }>;
    route_efficiency_score: string;
    expense_breakdown: {
        fuel: string;
        tolls: string;
        parking: string;
        meals: string;
        accommodation: string;
        maintenance: string;
        other: string;
    };
}

interface Props {
    trip: Trip;
    can_complete: boolean;
}

export default function TripComplete({ trip, can_complete }: Props) {
    const [calculatedMetrics, setCalculatedMetrics] = useState({
        distance: 0,
        efficiency: 0,
        duration: 0,
        totalCost: 0,
        costPerKm: 0,
    });

    const { data, setData, post, processing, errors, reset } = useForm<CompletionFormData>({
        start_odometer_km: trip.assignment.vehicle.current_mileage?.toString() || '',
        end_odometer_km: '',
        fuel_used_litres: '',
        fuel_cost: '',
        fuel_refills: [],
        actual_departure: '',
        actual_return: '',
        vehicle_condition_start: 'good',
        vehicle_condition_end: 'good',
        issues_reported: '',
        maintenance_notes: '',
        completion_remarks: '',
        passenger_feedback: [],
        route_efficiency_score: '8',
        expense_breakdown: {
            fuel: '',
            tolls: '',
            parking: '',
            meals: '',
            accommodation: '',
            maintenance: '',
            other: '',
        },
    });

    // Calculate metrics when relevant fields change
    useEffect(() => {
        const startOdo = parseFloat(data.start_odometer_km) || 0;
        const endOdo = parseFloat(data.end_odometer_km) || 0;
        const fuelUsed = parseFloat(data.fuel_used_litres) || 0;
        const fuelCost = parseFloat(data.fuel_cost) || 0;

        const distance = endOdo - startOdo;
        const efficiency = fuelUsed > 0 ? distance / fuelUsed : 0;
        
        // Calculate total cost from expense breakdown
        const expenses = Object.values(data.expense_breakdown).reduce((sum, val) => 
            sum + (parseFloat(val) || 0), 0
        );
        const totalCost = expenses + fuelCost;
        const costPerKm = distance > 0 ? totalCost / distance : 0;

        // Calculate duration
        let duration = 0;
        if (data.actual_departure && data.actual_return) {
            const start = new Date(data.actual_departure);
            const end = new Date(data.actual_return);
            duration = (end.getTime() - start.getTime()) / (1000 * 60); // minutes
        }

        setCalculatedMetrics({
            distance: Math.round(distance * 100) / 100,
            efficiency: Math.round(efficiency * 100) / 100,
            duration: Math.round(duration),
            totalCost: Math.round(totalCost * 100) / 100,
            costPerKm: Math.round(costPerKm * 100) / 100,
        });
    }, [data.start_odometer_km, data.end_odometer_km, data.fuel_used_litres, data.fuel_cost, data.expense_breakdown, data.actual_departure, data.actual_return]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/transport/trip-completion/${trip.id}/complete`, {
            onSuccess: () => {
                router.visit(`/transport/trips/${trip.id}`);
            },
        });
    };

    const addFuelRefill = () => {
        setData('fuel_refills', [...data.fuel_refills, {
            location: '',
            litres: '',
            cost: '',
            receipt_number: '',
        }]);
    };

    const removeFuelRefill = (index: number) => {
        const newRefills = data.fuel_refills.filter((_, i) => i !== index);
        setData('fuel_refills', newRefills);
    };

    const updateFuelRefill = (index: number, field: string, value: string) => {
        const newRefills = [...data.fuel_refills];
        newRefills[index] = { ...newRefills[index], [field]: value };
        setData('fuel_refills', newRefills);
    };

    const addPassengerFeedback = () => {
        setData('passenger_feedback', [...data.passenger_feedback, {
            name: '',
            rating: '5',
            comments: '',
        }]);
    };

    const removePassengerFeedback = (index: number) => {
        const newFeedback = data.passenger_feedback.filter((_, i) => i !== index);
        setData('passenger_feedback', newFeedback);
    };

    const updatePassengerFeedback = (index: number, field: string, value: string) => {
        const newFeedback = [...data.passenger_feedback];
        newFeedback[index] = { ...newFeedback[index], [field]: value };
        setData('passenger_feedback', newFeedback);
    };

    if (!can_complete) {
        return (
            <AuthenticatedLayout>
                <Head title={`Complete Trip ${trip.trip_number}`} />
                <div className="py-12">
                    <div className="max-w-4xl mx-auto sm:px-6 lg:px-8">
                        <Alert>
                            <AlertTriangle className="h-4 w-4" />
                            <AlertDescription>
                                This trip cannot be completed. Only trips in transit can be completed.
                            </AlertDescription>
                        </Alert>
                    </div>
                </div>
            </AuthenticatedLayout>
        );
    }

    return (
        <AuthenticatedLayout>
            <Head title={`Complete Trip ${trip.trip_number}`} />
            
            <div className="py-12">
                <div className="max-w-6xl mx-auto sm:px-6 lg:px-8">
                    {/* Header */}
                    <div className="mb-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <h1 className="text-3xl font-bold text-gray-900">Complete Trip</h1>
                                <p className="text-gray-600">Trip #{trip.trip_number}</p>
                            </div>
                            <Badge variant="outline" className="text-lg px-4 py-2">
                                {trip.status.replace('_', ' ').toUpperCase()}
                            </Badge>
                        </div>
                    </div>

                    {/* Trip Summary */}
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <MapPin className="w-5 h-5" />
                                Trip Summary
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <p className="text-sm text-gray-600">Route</p>
                                    <p className="font-semibold">{trip.origin} → {trip.destination}</p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-600">Driver</p>
                                    <p className="font-semibold">{trip.assignment.driver.name}</p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-600">Vehicle</p>
                                    <p className="font-semibold">
                                        {trip.assignment.vehicle.make} {trip.assignment.vehicle.model} 
                                        ({trip.assignment.vehicle.registration_number})
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Calculated Metrics */}
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Calculator className="w-5 h-5" />
                                Calculated Metrics
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-2 md:grid-cols-5 gap-4">
                                <div className="text-center">
                                    <p className="text-2xl font-bold text-blue-600">{calculatedMetrics.distance}</p>
                                    <p className="text-sm text-gray-600">Distance (km)</p>
                                </div>
                                <div className="text-center">
                                    <p className="text-2xl font-bold text-green-600">{calculatedMetrics.efficiency}</p>
                                    <p className="text-sm text-gray-600">Efficiency (km/L)</p>
                                </div>
                                <div className="text-center">
                                    <p className="text-2xl font-bold text-purple-600">{Math.floor(calculatedMetrics.duration / 60)}h {calculatedMetrics.duration % 60}m</p>
                                    <p className="text-sm text-gray-600">Duration</p>
                                </div>
                                <div className="text-center">
                                    <p className="text-2xl font-bold text-orange-600">KSh {calculatedMetrics.totalCost}</p>
                                    <p className="text-sm text-gray-600">Total Cost</p>
                                </div>
                                <div className="text-center">
                                    <p className="text-2xl font-bold text-red-600">KSh {calculatedMetrics.costPerKm}</p>
                                    <p className="text-sm text-gray-600">Cost/km</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Completion Form */}
                    <form onSubmit={handleSubmit}>
                        <Tabs defaultValue="basic" className="space-y-4">
                            <TabsList className="grid w-full grid-cols-5">
                                <TabsTrigger value="basic">Basic Info</TabsTrigger>
                                <TabsTrigger value="fuel">Fuel & Costs</TabsTrigger>
                                <TabsTrigger value="condition">Vehicle</TabsTrigger>
                                <TabsTrigger value="feedback">Feedback</TabsTrigger>
                                <TabsTrigger value="review">Review</TabsTrigger>
                            </TabsList>

                            {/* Basic Information */}
                            <TabsContent value="basic">
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <Clock className="w-5 h-5" />
                                            Basic Trip Information
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <Label htmlFor="start_odometer">Start Odometer (km) *</Label>
                                                <Input
                                                    id="start_odometer"
                                                    type="number"
                                                    step="0.1"
                                                    value={data.start_odometer_km}
                                                    onChange={(e) => setData('start_odometer_km', e.target.value)}
                                                    className={errors.start_odometer_km ? 'border-red-500' : ''}
                                                />
                                                {errors.start_odometer_km && (
                                                    <p className="text-red-500 text-sm mt-1">{errors.start_odometer_km}</p>
                                                )}
                                            </div>

                                            <div>
                                                <Label htmlFor="end_odometer">End Odometer (km) *</Label>
                                                <Input
                                                    id="end_odometer"
                                                    type="number"
                                                    step="0.1"
                                                    value={data.end_odometer_km}
                                                    onChange={(e) => setData('end_odometer_km', e.target.value)}
                                                    className={errors.end_odometer_km ? 'border-red-500' : ''}
                                                />
                                                {errors.end_odometer_km && (
                                                    <p className="text-red-500 text-sm mt-1">{errors.end_odometer_km}</p>
                                                )}
                                            </div>

                                            <div>
                                                <Label htmlFor="actual_departure">Actual Departure Time</Label>
                                                <Input
                                                    id="actual_departure"
                                                    type="datetime-local"
                                                    value={data.actual_departure}
                                                    onChange={(e) => setData('actual_departure', e.target.value)}
                                                />
                                            </div>

                                            <div>
                                                <Label htmlFor="actual_return">Actual Return Time</Label>
                                                <Input
                                                    id="actual_return"
                                                    type="datetime-local"
                                                    value={data.actual_return}
                                                    onChange={(e) => setData('actual_return', e.target.value)}
                                                />
                                            </div>
                                        </div>

                                        <div>
                                            <Label htmlFor="route_efficiency">Route Efficiency Score (1-10)</Label>
                                            <Input
                                                id="route_efficiency"
                                                type="number"
                                                min="1"
                                                max="10"
                                                step="0.1"
                                                value={data.route_efficiency_score}
                                                onChange={(e) => setData('route_efficiency_score', e.target.value)}
                                            />
                                        </div>
                                    </CardContent>
                                </Card>
                            </TabsContent>

                            {/* Fuel & Costs */}
                            <TabsContent value="fuel">
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <Fuel className="w-5 h-5" />
                                            Fuel & Cost Information
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-6">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <Label htmlFor="fuel_used">Total Fuel Used (Litres)</Label>
                                                <Input
                                                    id="fuel_used"
                                                    type="number"
                                                    step="0.1"
                                                    value={data.fuel_used_litres}
                                                    onChange={(e) => setData('fuel_used_litres', e.target.value)}
                                                />
                                            </div>

                                            <div>
                                                <Label htmlFor="fuel_cost">Total Fuel Cost (KSh)</Label>
                                                <Input
                                                    id="fuel_cost"
                                                    type="number"
                                                    step="0.01"
                                                    value={data.fuel_cost}
                                                    onChange={(e) => setData('fuel_cost', e.target.value)}
                                                />
                                            </div>
                                        </div>

                                        {/* Fuel Refills */}
                                        <div>
                                            <div className="flex items-center justify-between mb-4">
                                                <Label>Fuel Refills</Label>
                                                <Button type="button" onClick={addFuelRefill} variant="outline" size="sm">
                                                    Add Refill
                                                </Button>
                                            </div>
                                            
                                            {data.fuel_refills.map((refill, index) => (
                                                <div key={index} className="border rounded-lg p-4 mb-4">
                                                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                                                        <div>
                                                            <Label>Location</Label>
                                                            <Input
                                                                value={refill.location}
                                                                onChange={(e) => updateFuelRefill(index, 'location', e.target.value)}
                                                                placeholder="Fuel station"
                                                            />
                                                        </div>
                                                        <div>
                                                            <Label>Litres</Label>
                                                            <Input
                                                                type="number"
                                                                step="0.1"
                                                                value={refill.litres}
                                                                onChange={(e) => updateFuelRefill(index, 'litres', e.target.value)}
                                                            />
                                                        </div>
                                                        <div>
                                                            <Label>Cost (KSh)</Label>
                                                            <Input
                                                                type="number"
                                                                step="0.01"
                                                                value={refill.cost}
                                                                onChange={(e) => updateFuelRefill(index, 'cost', e.target.value)}
                                                            />
                                                        </div>
                                                        <div className="flex items-end">
                                                            <Button 
                                                                type="button" 
                                                                onClick={() => removeFuelRefill(index)}
                                                                variant="destructive"
                                                                size="sm"
                                                            >
                                                                Remove
                                                            </Button>
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>

                                        {/* Expense Breakdown */}
                                        <div>
                                            <Label className="text-lg font-semibold">Expense Breakdown (KSh)</Label>
                                            <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                                                <div>
                                                    <Label htmlFor="tolls">Tolls</Label>
                                                    <Input
                                                        id="tolls"
                                                        type="number"
                                                        step="0.01"
                                                        value={data.expense_breakdown.tolls}
                                                        onChange={(e) => setData('expense_breakdown', {
                                                            ...data.expense_breakdown,
                                                            tolls: e.target.value
                                                        })}
                                                    />
                                                </div>
                                                <div>
                                                    <Label htmlFor="parking">Parking</Label>
                                                    <Input
                                                        id="parking"
                                                        type="number"
                                                        step="0.01"
                                                        value={data.expense_breakdown.parking}
                                                        onChange={(e) => setData('expense_breakdown', {
                                                            ...data.expense_breakdown,
                                                            parking: e.target.value
                                                        })}
                                                    />
                                                </div>
                                                <div>
                                                    <Label htmlFor="meals">Meals</Label>
                                                    <Input
                                                        id="meals"
                                                        type="number"
                                                        step="0.01"
                                                        value={data.expense_breakdown.meals}
                                                        onChange={(e) => setData('expense_breakdown', {
                                                            ...data.expense_breakdown,
                                                            meals: e.target.value
                                                        })}
                                                    />
                                                </div>
                                                <div>
                                                    <Label htmlFor="accommodation">Accommodation</Label>
                                                    <Input
                                                        id="accommodation"
                                                        type="number"
                                                        step="0.01"
                                                        value={data.expense_breakdown.accommodation}
                                                        onChange={(e) => setData('expense_breakdown', {
                                                            ...data.expense_breakdown,
                                                            accommodation: e.target.value
                                                        })}
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            </TabsContent>

                            {/* Vehicle Condition */}
                            <TabsContent value="condition">
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <Car className="w-5 h-5" />
                                            Vehicle Condition & Issues
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-4">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <Label htmlFor="condition_start">Vehicle Condition at Start *</Label>
                                                <Select value={data.vehicle_condition_start} onValueChange={(value) => setData('vehicle_condition_start', value)}>
                                                    <SelectTrigger>
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="excellent">Excellent</SelectItem>
                                                        <SelectItem value="good">Good</SelectItem>
                                                        <SelectItem value="fair">Fair</SelectItem>
                                                        <SelectItem value="poor">Poor</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>

                                            <div>
                                                <Label htmlFor="condition_end">Vehicle Condition at End *</Label>
                                                <Select value={data.vehicle_condition_end} onValueChange={(value) => setData('vehicle_condition_end', value)}>
                                                    <SelectTrigger>
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="excellent">Excellent</SelectItem>
                                                        <SelectItem value="good">Good</SelectItem>
                                                        <SelectItem value="fair">Fair</SelectItem>
                                                        <SelectItem value="poor">Poor</SelectItem>
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        </div>

                                        <div>
                                            <Label htmlFor="issues_reported">Issues Reported</Label>
                                            <Textarea
                                                id="issues_reported"
                                                value={data.issues_reported}
                                                onChange={(e) => setData('issues_reported', e.target.value)}
                                                placeholder="Describe any issues encountered during the trip..."
                                                rows={4}
                                            />
                                        </div>

                                        <div>
                                            <Label htmlFor="maintenance_notes">Maintenance Notes</Label>
                                            <Textarea
                                                id="maintenance_notes"
                                                value={data.maintenance_notes}
                                                onChange={(e) => setData('maintenance_notes', e.target.value)}
                                                placeholder="Any maintenance observations or recommendations..."
                                                rows={3}
                                            />
                                        </div>
                                    </CardContent>
                                </Card>
                            </TabsContent>

                            {/* Passenger Feedback */}
                            <TabsContent value="feedback">
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <Users className="w-5 h-5" />
                                            Passenger Feedback & Remarks
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-6">
                                        {/* Passenger Feedback */}
                                        <div>
                                            <div className="flex items-center justify-between mb-4">
                                                <Label>Passenger Feedback</Label>
                                                <Button type="button" onClick={addPassengerFeedback} variant="outline" size="sm">
                                                    Add Feedback
                                                </Button>
                                            </div>
                                            
                                            {data.passenger_feedback.map((feedback, index) => (
                                                <div key={index} className="border rounded-lg p-4 mb-4">
                                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                        <div>
                                                            <Label>Passenger Name</Label>
                                                            <Input
                                                                value={feedback.name}
                                                                onChange={(e) => updatePassengerFeedback(index, 'name', e.target.value)}
                                                                placeholder="Passenger name"
                                                            />
                                                        </div>
                                                        <div>
                                                            <Label>Rating (1-5)</Label>
                                                            <Select 
                                                                value={feedback.rating} 
                                                                onValueChange={(value) => updatePassengerFeedback(index, 'rating', value)}
                                                            >
                                                                <SelectTrigger>
                                                                    <SelectValue />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    <SelectItem value="1">1 - Poor</SelectItem>
                                                                    <SelectItem value="2">2 - Fair</SelectItem>
                                                                    <SelectItem value="3">3 - Good</SelectItem>
                                                                    <SelectItem value="4">4 - Very Good</SelectItem>
                                                                    <SelectItem value="5">5 - Excellent</SelectItem>
                                                                </SelectContent>
                                                            </Select>
                                                        </div>
                                                        <div className="flex items-end">
                                                            <Button 
                                                                type="button" 
                                                                onClick={() => removePassengerFeedback(index)}
                                                                variant="destructive"
                                                                size="sm"
                                                            >
                                                                Remove
                                                            </Button>
                                                        </div>
                                                    </div>
                                                    <div className="mt-4">
                                                        <Label>Comments</Label>
                                                        <Textarea
                                                            value={feedback.comments}
                                                            onChange={(e) => updatePassengerFeedback(index, 'comments', e.target.value)}
                                                            placeholder="Additional comments..."
                                                            rows={2}
                                                        />
                                                    </div>
                                                </div>
                                            ))}
                                        </div>

                                        <div>
                                            <Label htmlFor="completion_remarks">Completion Remarks</Label>
                                            <Textarea
                                                id="completion_remarks"
                                                value={data.completion_remarks}
                                                onChange={(e) => setData('completion_remarks', e.target.value)}
                                                placeholder="Overall trip completion remarks and observations..."
                                                rows={4}
                                            />
                                        </div>
                                    </CardContent>
                                </Card>
                            </TabsContent>

                            {/* Review */}
                            <TabsContent value="review">
                                <Card>
                                    <CardHeader>
                                        <CardTitle className="flex items-center gap-2">
                                            <FileText className="w-5 h-5" />
                                            Review & Submit
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent className="space-y-6">
                                        {/* Summary */}
                                        <div className="bg-gray-50 rounded-lg p-4">
                                            <h3 className="font-semibold mb-4">Trip Completion Summary</h3>
                                            <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                                <div>
                                                    <p className="text-gray-600">Distance</p>
                                                    <p className="font-semibold">{calculatedMetrics.distance} km</p>
                                                </div>
                                                <div>
                                                    <p className="text-gray-600">Fuel Efficiency</p>
                                                    <p className="font-semibold">{calculatedMetrics.efficiency} km/L</p>
                                                </div>
                                                <div>
                                                    <p className="text-gray-600">Total Cost</p>
                                                    <p className="font-semibold">KSh {calculatedMetrics.totalCost}</p>
                                                </div>
                                                <div>
                                                    <p className="text-gray-600">Cost per KM</p>
                                                    <p className="font-semibold">KSh {calculatedMetrics.costPerKm}</p>
                                                </div>
                                            </div>
                                        </div>

                                        {/* Warnings */}
                                        {calculatedMetrics.efficiency < 8 && calculatedMetrics.efficiency > 0 && (
                                            <Alert>
                                                <AlertTriangle className="h-4 w-4" />
                                                <AlertDescription>
                                                    Low fuel efficiency detected ({calculatedMetrics.efficiency} km/L). This may trigger a maintenance alert.
                                                </AlertDescription>
                                            </Alert>
                                        )}

                                        {data.vehicle_condition_end === 'poor' && (
                                            <Alert>
                                                <Wrench className="h-4 w-4" />
                                                <AlertDescription>
                                                    Vehicle condition marked as poor. Maintenance will be required.
                                                </AlertDescription>
                                            </Alert>
                                        )}

                                        {/* Submit Button */}
                                        <div className="flex justify-end space-x-4">
                                            <Button 
                                                type="button" 
                                                variant="outline"
                                                onClick={() => router.visit(`/transport/trips/${trip.id}`)}
                                            >
                                                Cancel
                                            </Button>
                                            <Button 
                                                type="submit" 
                                                disabled={processing}
                                                className="bg-green-600 hover:bg-green-700"
                                            >
                                                {processing ? 'Completing...' : 'Complete Trip'}
                                            </Button>
                                        </div>
                                    </CardContent>
                                </Card>
                            </TabsContent>
                        </Tabs>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}