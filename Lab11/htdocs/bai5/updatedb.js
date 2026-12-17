const mongoose = require('mongoose')
mongoose.connect('mongodb://127.0.0.1:27017/webnhom4');

const userSchema = new mongoose.Schema({
  name: String,
  age: Number
})
const user = mongoose.model('user', userSchema)

const updateUser = async () => {
  try {
    await user.updateOne({ age: { $gte: 40 } }, { name: "quannew" });
    const userFind = await user.findOne();
    console.log("Update user: " + userFind);
  } catch (err) {
    console.log(err);
  }
  mongoose.disconnect();
}
updateUser();
