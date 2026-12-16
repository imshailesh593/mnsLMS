<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment_history;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PurchaseController extends Controller
{
    public function purchase_history()
    {
        $page_data['payments'] = Payment_history::join('courses', 'payment_histories.course_id', 'courses.id')
            ->join('users', 'payment_histories.user_id', 'users.id')
            ->where('payment_histories.user_id', auth()->user()->id)
            ->select('payment_histories.*', 'courses.title as course_title', 'users.name as user_name')
            ->latest('id')->paginate(10);
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.purchase_history.index';
        return view($view_path, $page_data);
    }

    public function invoice($id)
    {
        // validate course id
        if (!is_numeric($id) && $id < 1) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        // check existence
        $payment = Payment_history::join('courses', 'payment_histories.course_id', 'courses.id')
            ->join('users', 'payment_histories.user_id', 'users.id')
            ->where('payment_histories.id', $id)
            ->where('payment_histories.user_id', auth()->user()->id)
            ->select('payment_histories.*', 'courses.title as course_title', 'users.name as user_name')->first();
        if (!$payment) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        $page_data['invoice'] = $payment;
        $view_path            = 'frontend.' . get_frontend_settings('theme') . '.student.purchase_history.invoice';
        return view($view_path, $page_data);
    }

    public function purchase_course($course_id)
    {
        // validate course id
        if (!is_numeric($course_id) && $course_id < 1) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        // check personal course
        if (Course::where('id', $course_id)->where('user_id', auth()->user()->id)->exists()) {
            Session::flash('error', get_phrase('Ops! You own this course.'));
            return redirect()->back();
        }

        // Check if the course is purchased and not expired
        $existingEnrollment = Enrollment::where('user_id', auth()->user()->id)
            ->where('course_id', $course_id)
            ->where(function ($query) {
                $query->where('expiry_date', '>', now()->timestamp)
                    ->orWhereNull('expiry_date');
            })
            ->exists();

        if ($existingEnrollment) {
            Session::flash('error', get_phrase('You already enrolled in this course'));
            return redirect()->back();
        }

        // get course details by id
        $course_details = Course::where('id', $course_id)->first();

        // if course doesn't exist redirect back
        if (!$course_details) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        // if course is free then enroll user and redirect to my courses
        if ($course_details->is_paid == 0) {
            $enrollment['user_id']         = auth()->user()->id;
            $enrollment['course_id']       = $course_id;
            $enrollment['enrollment_type'] = 'free';
            $enrollment['entry_date']      = time();

            $course_details = get_course_info($course_id);

            if ($course_details->expiry_period > 0) {
                $days = $course_details->expiry_period * 30;
                $enrollment['expiry_date'] = strtotime("+" . $days . " days");
            } else {
                $enrollment['expiry_date'] = null;
            }

            Enrollment::insert($enrollment);
            return redirect()->route('my.courses');
        } else {
            $query = CartItem::where('course_id', $course_id)->where('user_id', auth()->user()->id);
            if ($query->count() == 0) {
                CartItem::insert(['user_id' => auth()->user()->id, 'course_id' => $course_id, 'created_at' => date('Y-m-d H:i:s')]);
                return redirect(route('cart'));
            } elseif ($query->count() == 1) {
                return redirect(route('cart'));
            }
        }

        // redirect to cart store
        return redirect()->back();
    }

    public function payout(Request $request)
    {
        $user = auth()->user();

        // Only courses actually in the user's cart (or gifted) can be bought; never trust client prices.
        $requested = json_decode((string) $request->items, true);
        if (!is_array($requested) || count($requested) === 0) {
            Session::flash('error', get_phrase('Your cart is empty.'));
            return redirect()->route('cart');
        }
        $requested = array_values(array_unique(array_filter(array_map('intval', $requested))));

        $gifted_user_id = null;
        $courses        = $requested;

        if ($request->gifted_user_email) {
            $gifted_user_id = User::where('role', '!=', 'admin')->where('email', $request->gifted_user_email)->value('id');
            if (!$gifted_user_id) {
                // generic message: do not reveal which emails exist
                Session::flash('error', get_phrase('Unable to process this gift request.'));
                return redirect()->back();
            }
            $courses = array_values(array_filter($courses, fn($id) => enroll_status($id, $gifted_user_id) !== 'valid'));
            if (count($courses) === 0) {
                Session::flash('error', get_phrase('User already enrolled.'));
                return redirect()->back();
            }
        } else {
            $in_cart = CartItem::where('user_id', $user->id)->whereIn('course_id', $courses)->pluck('course_id')->all();
            $courses = array_values(array_intersect($courses, $in_cart));
            $courses = array_values(array_filter($courses, fn($id) => enroll_status($id, $user->id) !== 'valid'));
        }

        $selected_courses = Course::whereIn('id', $courses)->where('user_id', '!=', $user->id)->get();
        if ($selected_courses->isEmpty()) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->route('cart');
        }

        $items    = [];
        $subtotal = 0;
        foreach ($selected_courses as $course) {
            $discount_price = ($course->discount_flag && $course->discounted_price > 0) ? (float) $course->discounted_price : 0;
            $unit           = $discount_price > 0 ? $discount_price : (float) $course->price;
            $subtotal      += $unit;
            $items[] = [
                'id'             => $course->id,
                'title'          => $course->title,
                'subtitle'       => '',
                'price'          => $course->price,
                'discount_price' => $discount_price,
            ];
        }

        // Coupon: re-validated server-side
        $coupon_discount = 0;
        $coupon_code     = null;
        if ($request->coupon_code) {
            $coupon = Coupon::where('code', $request->coupon_code)->first();
            if ($coupon && (!$coupon->status || time() < $coupon->expiry)) {
                $coupon_discount = round($subtotal * ((float) $coupon->discount / 100), 2);
                $coupon_code     = $coupon->code;
            }
        }

        $tax     = round(((float) get_settings('course_selling_tax') / 100) * ($subtotal - $coupon_discount), 2);
        $payable = round(max($subtotal - $coupon_discount + $tax, 0), 2);

        $payment_details = [
            'items'          => $items,
            'custom_field'   => [
                'item_type'       => 'course',
                'pay_for'         => 'course payment',
                'user_id'         => $user->id,
                'user_photo'      => $user->photo,
                'cart_id'         => $selected_courses->pluck('id')->all(),
                'coupon_discount' => $coupon_discount,
                'gifted_user_id'  => $gifted_user_id ?? '',
            ],
            'success_method' => [
                'model_name'    => 'PurchaseCourse',
                'function_name' => 'purchase_course',
            ],
            'tax'            => $tax,
            'coupon'         => $coupon_code,
            'no_of_kids'     => 1,
            'payable_amount' => $payable,
            'cancel_url'     => route('cart'),
            'success_url'    => route('payment.success', ''),
        ];

        Session::put(['payment_details' => $payment_details]);
        return redirect()->route('payment');
    }
}
