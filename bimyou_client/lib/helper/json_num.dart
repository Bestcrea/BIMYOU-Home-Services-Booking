/// Reads a JSON number that the API may send as a number or as text
/// (Laravel serialises decimal columns such as `rating_avg` as "4.50").
double? asDouble(Object? value) {
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value.trim());
  return null;
}
